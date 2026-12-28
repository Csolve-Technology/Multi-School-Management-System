<?php

namespace App\Services;

use App\CityOnlineExam;
use App\CityOnlineExamTarget;
use App\OnlineExamStudentAnswerMarking;
use App\SmOnlineExam;
use App\SmOnlineExamTimeExtension;
use App\SmStudentTakeOnlineExam;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OnlineExamTimeExtensionService
{
    public const REOPEN_HOURS = 2;
    public const MAX_MINUTES = 120;

    public function canAddTime(SmOnlineExam $exam): bool
    {
        if ((int) $exam->status !== 1) {
            return false;
        }

        $attemptService = app(OnlineExamAttemptService::class);
        $attemptService->applySchoolTimezone((int) $exam->school_id);
        $now = Carbon::now();
        if ($now->lt($attemptService->examStartsAt($exam))) {
            return false;
        }

        $endsAt = $attemptService->examEndsAt($exam);
        if ($now->lte($endsAt)) {
            return true;
        }

        return $now->lte($endsAt->copy()->addHours(self::REOPEN_HOURS));
    }

    public function canAddCityTime(CityOnlineExam $cityExam): bool
    {
        $targets = CityOnlineExamTarget::where('city_online_exam_id', $cityExam->id)->get();
        if ($targets->isEmpty()) {
            return false;
        }

        $found = false;
        foreach ($targets as $target) {
            $exam = app(CityOnlineExamService::class)->schoolExam($target);
            if (!$exam || !$this->canAddTime($exam)) {
                return false;
            }
            $found = true;
        }

        return $found;
    }

    public function addSchoolTime(SmOnlineExam $exam, int $minutes): array
    {
        if ($exam->exam_scope === 'city' && $exam->city_online_exam_id) {
            $cityExam = CityOnlineExam::find($exam->city_online_exam_id);
            if (!$cityExam) {
                return ['error' => 'The city exam could not be found.'];
            }

            return $this->addCityTime($cityExam, $minutes);
        }

        return $this->extendExams([$exam], $minutes, null);
    }

    public function addCityTime(CityOnlineExam $cityExam, int $minutes): array
    {
        $exams = [];
        $targets = CityOnlineExamTarget::where('city_online_exam_id', $cityExam->id)->get();
        foreach ($targets as $target) {
            $exam = app(CityOnlineExamService::class)->schoolExam($target);
            if ($exam) {
                $exams[] = $exam;
            }
        }
        if ($exams === []) {
            return ['error' => 'The city exam has no school copies.'];
        }

        return $this->extendExams($exams, $minutes, $cityExam);
    }

    public function remainingSeconds(SmOnlineExam $exam): int
    {
        $attemptService = app(OnlineExamAttemptService::class);
        $attemptService->applySchoolTimezone((int) $exam->school_id);
        $seconds = $attemptService->examEndsAt($exam)->getTimestamp() - Carbon::now()->getTimestamp();

        return max(0, $seconds);
    }

    private function extendExams(array $exams, int $minutes, ?CityOnlineExam $cityExam): array
    {
        if ($minutes < 1 || $minutes > self::MAX_MINUTES) {
            return ['error' => 'Add between 1 and ' . self::MAX_MINUTES . ' minutes.'];
        }

        try {
            return DB::transaction(function () use ($exams, $minutes, $cityExam) {
                $lockedExams = [];
                $sharedEnd = null;
                $previousEnds = [];
                foreach ($exams as $exam) {
                    $locked = SmOnlineExam::withoutGlobalScopes()
                        ->where('id', $exam->id)
                        ->lockForUpdate()
                        ->first();
                    if (!$locked || !$this->canAddTime($locked)) {
                        throw new \RuntimeException('Time can be added only while the exam is active, or within two hours after it ends.');
                    }

                    $attemptService = app(OnlineExamAttemptService::class);
                    $attemptService->applySchoolTimezone((int) $locked->school_id);
                    $previousEnd = $attemptService->examEndsAt($locked);
                    $now = Carbon::now();
                    $base = $now->gt($previousEnd) ? $now : $previousEnd;
                    $examEnd = $base->copy()->addMinutes($minutes);
                    if ($sharedEnd === null || $examEnd->gt($sharedEnd)) {
                        $sharedEnd = $examEnd;
                    }
                    $lockedExams[] = $locked;
                    $previousEnds[$locked->id] = $previousEnd;
                }

                foreach ($lockedExams as $locked) {
                    $previousEnd = $previousEnds[$locked->id];
                    $examEnd = $sharedEnd;
                    $snapshot = $this->rollbackMarks($locked);
                    $this->reopenAttempts($locked);
                    $this->writeEnd($locked, $examEnd);

                    SmOnlineExamTimeExtension::create([
                        'city_online_exam_id' => $cityExam?->id,
                        'online_exam_id' => $locked->id,
                        'school_id' => $locked->school_id,
                        'academic_id' => $locked->academic_id,
                        'previous_end' => $previousEnd->format('Y-m-d H:i:s'),
                        'new_end' => $examEnd->format('Y-m-d H:i:s'),
                        'minutes' => $minutes,
                        'marks_snapshot' => json_encode($snapshot),
                        'created_by' => Auth::id(),
                    ]);
                }

                if ($cityExam && $sharedEnd) {
                    $cityExam->end_time = $sharedEnd->format('H:i:s');
                    $cityExam->end_date_time = $sharedEnd->format('Y-m-d H:i:s');
                    $cityExam->save();
                }

                return [
                    'ends_at' => $sharedEnd?->format('Y-m-d H:i:s'),
                    'minutes' => $minutes,
                ];
            });
        } catch (\RuntimeException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function writeEnd(SmOnlineExam $exam, Carbon $end): void
    {
        $exam->end_time = $end->format('H:i:s');
        $exam->end_date_time = $end->format('Y-m-d H:i:s');
        $exam->save();
    }

    private function reopenAttempts(SmOnlineExam $exam): void
    {
        $attempts = SmStudentTakeOnlineExam::where('online_exam_id', $exam->id)
            ->where('school_id', $exam->school_id)
            ->get();

        foreach ($attempts as $attempt) {
            $attempt->student_done = 0;
            $attempt->status = 1;
            $attempt->total_marks = null;
            if (Schema::hasColumn('sm_student_take_online_exams', 'security_status')) {
                $attempt->security_status = OnlineExamAttemptService::STATUS_ACTIVE;
                $attempt->leave_started_at = null;
            }
            $attempt->save();
        }
    }

    private function rollbackMarks(SmOnlineExam $exam): array
    {
        $attempts = SmStudentTakeOnlineExam::where('online_exam_id', $exam->id)
            ->where('school_id', $exam->school_id)
            ->get(['id', 'student_id', 'status', 'student_done', 'total_marks', 'security_status']);

        $answers = OnlineExamStudentAnswerMarking::where('online_exam_id', $exam->id)
            ->where('school_id', $exam->school_id)
            ->get(['id', 'student_id', 'question_id', 'obtain_marks', 'answer_status', 'marked_by']);

        OnlineExamStudentAnswerMarking::where('online_exam_id', $exam->id)
            ->where('school_id', $exam->school_id)
            ->update([
                'obtain_marks' => null,
                'answer_status' => null,
                'marked_by' => 0,
            ]);

        return [
            'attempts' => $attempts->toArray(),
            'answers' => $answers->toArray(),
        ];
    }
}
