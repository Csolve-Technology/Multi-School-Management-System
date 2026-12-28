<?php

namespace App\Services;

use App\Models\StudentRecord;
use App\SmGeneralSettings;
use App\SmOnlineExam;
use App\SmOnlineExamViolation;
use App\SmStudent;
use App\OnlineExamStudentAnswerMarking;
use App\SmOnlineExamQuestionAssign;
use App\SmStudentTakeOnlineExam;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OnlineExamAttemptService
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_LOCKED = 'locked';

    public const HEARTBEAT_STALE_SECONDS = 25;
    public const VIOLATION_DEBOUNCE_SECONDS = 2;

    public function attemptColumnsReady(): bool
    {
        return Schema::hasColumn('sm_student_take_online_exams', 'attempt_token');
    }

    public function applySchoolTimezone(?int $schoolId = null): void
    {
        $schoolId = $schoolId ?: (Auth::check() ? (int) Auth::user()->school_id : 1);
        $timeZone = SmGeneralSettings::join('sm_time_zones', 'sm_time_zones.id', '=', 'sm_general_settings.time_zone_id')
            ->where('sm_general_settings.school_id', $schoolId)
            ->value('sm_time_zones.time_zone');

        date_default_timezone_set($timeZone ?: config('app.timezone', 'UTC'));
    }

    public function examStartsAt(SmOnlineExam $exam): Carbon
    {
        return Carbon::parse(trim($exam->date . ' ' . $exam->start_time));
    }

    public function examEndsAt(SmOnlineExam $exam): Carbon
    {
        if (!empty($exam->end_date_time)) {
            return Carbon::parse($exam->end_date_time);
        }

        return Carbon::parse(trim($exam->date . ' ' . $exam->end_time));
    }

    public function studentCanTake(SmOnlineExam $exam, SmStudent $student): bool
    {
        if ((int) $exam->school_id !== (int) Auth::user()->school_id) {
            return false;
        }

        if ((int) $exam->status !== 1) {
            return false;
        }

        if (moduleStatusCheck('University')) {
            return StudentRecord::where('student_id', $student->id)
                ->where('school_id', Auth::user()->school_id)
                ->where('active_status', 1)
                ->when($exam->un_section_id, function ($query) use ($exam) {
                    $query->where('un_section_id', $exam->un_section_id);
                })
                ->exists();
        }

        return studentRecords(null, $student->id)
            ->where('class_id', $exam->class_id)
            ->whereIn('section_id', $exam->sectionIds() ?: [0])
            ->exists();
    }

    public function findAttempt(int $examId, int $studentId): ?SmStudentTakeOnlineExam
    {
        return SmStudentTakeOnlineExam::where('online_exam_id', $examId)
            ->where('student_id', $studentId)
            ->where('school_id', Auth::user()->school_id)
            ->orderByDesc('student_done')
            ->orderByDesc('id')
            ->first();
    }

    public function entryBlockReason(SmOnlineExam $exam, SmStudent $student): ?string
    {
        $this->applySchoolTimezone((int) $exam->school_id);

        if (!$this->studentCanTake($exam, $student)) {
            return __('exam.exam_not_available');
        }

        $now = Carbon::now();
        if ($now->lt($this->examStartsAt($exam))) {
            return __('exam.exam_not_started');
        }
        if ($now->gt($this->examEndsAt($exam))) {
            return __('exam.exam_time_finished');
        }

        $attempt = $this->findAttempt((int) $exam->id, (int) $student->id);
        if ($attempt && ((int) $attempt->student_done === 1 || $attempt->security_status === self::STATUS_SUBMITTED)) {
            return __('exam.already_submitted');
        }
        if ($attempt && $attempt->security_status === self::STATUS_LOCKED) {
            return __('exam.exam_attempt_locked');
        }

        return null;
    }

    public function startOrResume(SmOnlineExam $exam, SmStudent $student): SmStudentTakeOnlineExam
    {
        $attempt = $this->findAttempt((int) $exam->id, (int) $student->id);
        $recordId = $this->studentRecordId($exam, $student);
        $isNew = false;

        if (!$attempt) {
            $attempt = new SmStudentTakeOnlineExam();
            $attempt->student_id = $student->id;
            $attempt->online_exam_id = $exam->id;
            $attempt->school_id = Auth::user()->school_id;
            $attempt->record_id = $recordId;
            $attempt->student_done = 0;
            $attempt->status = 0;
            if (moduleStatusCheck('University')) {
                $attempt->un_academic_id = getAcademicId();
            } else {
                $attempt->academic_id = getAcademicId();
            }
            $isNew = true;
        }

        if ($this->attemptColumnsReady()) {
            if (empty($attempt->attempt_token)) {
                $attempt->attempt_token = Str::random(40);
            }
            if (empty($attempt->attempt_started_at)) {
                $attempt->attempt_started_at = now();
            }
            if (empty($attempt->security_status)) {
                $attempt->security_status = self::STATUS_ACTIVE;
            }
            $attempt->violation_count = (int) $attempt->violation_count;
        }

        $attempt->save();

        if ($this->attemptColumnsReady() && $exam->securityEnabled() && !$isNew) {
            $before = (int) $attempt->violation_count;
            $this->countReturnIfLeft($exam, $attempt);
            $attempt->refresh();
            if ((int) $attempt->violation_count > $before) {
                session([
                    'online_exam_resume_warning_' . $exam->id => [
                        'counted' => true,
                        'event_type' => 'page_leave',
                        'violation_count' => (int) $attempt->violation_count,
                        'remaining' => max(0, $exam->securityMaxViolations() - (int) $attempt->violation_count),
                        'limit_reached' => false,
                    ],
                ]);
            }
        }

        if ($this->attemptColumnsReady()) {
            $attempt->last_heartbeat_at = now();
            $attempt->save();
        }

        $this->rememberQuestionOrder($exam, $attempt->fresh());

        return $attempt->fresh();
    }

    public function reviewQuestions(SmOnlineExam $exam, ?SmStudentTakeOnlineExam $attempt)
    {
        $questions = SmOnlineExamQuestionAssign::with('questionBank.questionMu')
            ->where('online_exam_id', $exam->id)
            ->where('school_id', $exam->school_id)
            ->orderByDesc('id')
            ->get()
            ->unique('question_bank_id')
            ->values();

        return $this->orderAssignedQuestions($exam, $attempt, $questions);
    }

    public function orderAssignedQuestions(SmOnlineExam $exam, ?SmStudentTakeOnlineExam $attempt, $questions)
    {
        $questions = collect($questions)->values();
        if ($questions->isEmpty()) {
            return $questions;
        }

        $order = $this->questionOrderIds($exam, $attempt, $questions->pluck('id')->map(fn ($id) => (int) $id)->all());
        if ($order === []) {
            return $questions;
        }

        $byId = $questions->keyBy('id');

        return collect($order)->map(function ($id) use ($byId) {
            return $byId->get($id);
        })->filter()->values();
    }

    public function shuffledIds(array $ids, string $seed, int $times): array
    {
        $ids = array_values($ids);
        $times = max(1, $times);
        for ($pass = 1; $pass <= $times; $pass++) {
            $ids = $this->shuffleOnce($ids, $seed . ':' . $pass);
        }

        return $ids;
    }

    public function heartbeat(SmStudentTakeOnlineExam $attempt, string $token): bool
    {
        if (!$this->tokenMatches($attempt, $token) || !$this->attemptIsOpen($attempt)) {
            return false;
        }

        $attempt->last_heartbeat_at = now();
        $attempt->save();

        return true;
    }

    public function markLeft(SmStudentTakeOnlineExam $attempt, string $token): bool
    {
        if (!$this->tokenMatches($attempt, $token) || !$this->attemptIsOpen($attempt)) {
            return false;
        }

        if (empty($attempt->leave_started_at)) {
            $attempt->leave_started_at = now();
            $attempt->save();
        }

        return true;
    }

    public function recordViolation(SmOnlineExam $exam, SmStudentTakeOnlineExam $attempt, string $token, string $eventType, ?string $details = null): array
    {
        if (!$this->tokenMatches($attempt, $token) || !$this->attemptIsOpen($attempt)) {
            return ['accepted' => false, 'counted' => false, 'violation_count' => (int) $attempt->violation_count];
        }

        if (!$exam->securityEnabled() || !$this->eventCounts($exam, $eventType)) {
            $attempt->leave_started_at = null;
            $attempt->save();

            return ['accepted' => true, 'counted' => false, 'violation_count' => (int) $attempt->violation_count];
        }

        if ($attempt->last_violation_at && Carbon::parse($attempt->last_violation_at)->gt(now()->subSeconds(self::VIOLATION_DEBOUNCE_SECONDS))) {
            $attempt->leave_started_at = null;
            $attempt->save();

            return ['accepted' => true, 'counted' => false, 'violation_count' => (int) $attempt->violation_count];
        }

        $attempt->violation_count = (int) $attempt->violation_count + 1;
        $attempt->last_violation_at = now();
        $attempt->leave_started_at = null;
        $attempt->last_heartbeat_at = now();
        $attempt->save();

        $this->storeViolation($exam, $attempt, $eventType, $details);

        $max = $exam->securityMaxViolations();
        $count = (int) $attempt->violation_count;
        $result = [
            'accepted' => true,
            'counted' => true,
            'violation_count' => $count,
            'max_violations' => $max,
            'remaining' => max(0, $max - $count),
            'event_type' => $eventType,
            'limit_reached' => false,
            'action' => null,
            'redirect' => null,
        ];

        if ($count >= $max) {
            $closed = $this->closeForViolationLimit($exam, $attempt);
            $result['limit_reached'] = true;
            $result['action'] = $closed['action'];
            $result['redirect'] = $closed['redirect'];
        }

        return $result;
    }

    public function markMonitorReady(SmStudentTakeOnlineExam $attempt, string $token): bool
    {
        if (!$this->tokenMatches($attempt, $token) || !$this->attemptIsOpen($attempt)) {
            return false;
        }

        if (Schema::hasColumn('sm_student_take_online_exams', 'monitor_ready_at')) {
            $attempt->monitor_ready_at = now();
            $attempt->last_heartbeat_at = now();
            $attempt->save();
        }

        return true;
    }

    public function answerBlockReason(SmOnlineExam $exam, SmStudent $student, ?SmStudentTakeOnlineExam $attempt): ?string
    {
        $this->applySchoolTimezone((int) $exam->school_id);

        if (!$this->studentCanTake($exam, $student)) {
            return __('exam.exam_not_available');
        }

        $now = Carbon::now();
        if ($now->lt($this->examStartsAt($exam))) {
            return __('exam.exam_not_started');
        }
        if ($now->gt($this->examEndsAt($exam))) {
            return __('exam.exam_time_finished');
        }

        if ($attempt && !$this->attemptIsOpen($attempt)) {
            return $attempt->security_status === self::STATUS_LOCKED
                ? __('exam.exam_attempt_locked')
                : __('exam.already_submitted');
        }

        if ($exam->securityEnabled()) {
            if (!$attempt || (Schema::hasColumn('sm_student_take_online_exams', 'monitor_ready_at') && empty($attempt->monitor_ready_at))) {
                return __('exam.exam_monitor_required');
            }
        }

        return null;
    }

    public function closeRedirect(SmOnlineExam $exam, SmStudentTakeOnlineExam $attempt): string
    {
        if ($attempt->security_status === self::STATUS_LOCKED) {
            return route('student_online_exam');
        }

        if ((int) $exam->auto_mark === 1) {
            return route('student_view_result');
        }

        return route('student_online_exam');
    }

    public function lockAttempt(SmStudentTakeOnlineExam $attempt): void
    {
        $attempt->security_status = self::STATUS_LOCKED;
        $attempt->leave_started_at = null;
        $attempt->save();
    }

    public function examHasEnded(SmOnlineExam $exam): bool
    {
        $this->applySchoolTimezone((int) $exam->school_id);

        return Carbon::now()->gt($this->examEndsAt($exam));
    }

    public function submitIfExpired(SmOnlineExam $exam, ?SmStudentTakeOnlineExam $attempt): bool
    {
        if (!$attempt || (int) $attempt->student_done === 1) {
            return false;
        }

        return (bool) DB::transaction(function () use ($exam, $attempt) {
            $lockedExam = SmOnlineExam::withoutGlobalScopes()
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->first();
            if (!$lockedExam || !$this->examHasEnded($lockedExam)) {
                return false;
            }

            $lockedAttempt = SmStudentTakeOnlineExam::where('id', $attempt->id)->lockForUpdate()->first();
            if (!$lockedAttempt || (int) $lockedAttempt->student_done === 1) {
                return false;
            }

            $this->submitFromSavedAnswers($lockedExam, $lockedAttempt);
            $attempt->refresh();

            return true;
        });
    }

    public function submitExpiredAttempts(SmOnlineExam $exam): void
    {
        DB::transaction(function () use ($exam) {
            $lockedExam = SmOnlineExam::withoutGlobalScopes()
                ->where('id', $exam->id)
                ->lockForUpdate()
                ->first();
            if (!$lockedExam || !$this->examHasEnded($lockedExam)) {
                return;
            }

            SmStudentTakeOnlineExam::where('online_exam_id', $lockedExam->id)
                ->where('school_id', $lockedExam->school_id)
                ->where('student_done', 0)
                ->lockForUpdate()
                ->get()
                ->each(function (SmStudentTakeOnlineExam $attempt) use ($lockedExam) {
                    $this->submitFromSavedAnswers($lockedExam, $attempt);
                });
        });
    }

    public function unlockAttempt(SmOnlineExam $exam, SmStudentTakeOnlineExam $attempt): bool
    {
        if ($exam->securityViolationAction() !== SmOnlineExam::SECURITY_ACTION_LOCK) {
            return false;
        }
        if ($attempt->security_status !== self::STATUS_LOCKED || (int) $attempt->student_done === 1) {
            return false;
        }
        if ($this->examHasEnded($exam)) {
            return false;
        }

        $attempt->security_status = self::STATUS_ACTIVE;
        $attempt->leave_started_at = null;
        $attempt->save();

        return true;
    }

    public function submitFromSavedAnswers(SmOnlineExam $exam, SmStudentTakeOnlineExam $attempt): void
    {
        $this->markSubmitted($attempt);

        if ((int) $exam->auto_mark !== 1) {
            $attempt->status = 1;
            $attempt->save();
            return;
        }

        $totalMarks = OnlineExamStudentAnswerMarking::where('online_exam_id', $exam->id)
            ->where('student_id', $attempt->student_id)
            ->sum('obtain_marks');

        $attempt->total_marks = $totalMarks;
        $attempt->status = 2;
        $attempt->save();
    }

    public function markSubmitted(SmStudentTakeOnlineExam $attempt): void
    {
        $attempt->student_done = 1;
        if ($this->attemptColumnsReady()) {
            $attempt->security_status = self::STATUS_SUBMITTED;
            $attempt->leave_started_at = null;
        }
        $attempt->save();
    }

    public function attemptIsOpen(SmStudentTakeOnlineExam $attempt): bool
    {
        if ((int) $attempt->student_done === 1) {
            return false;
        }

        if (!$this->attemptColumnsReady()) {
            return true;
        }

        return !in_array($attempt->security_status, [self::STATUS_SUBMITTED, self::STATUS_LOCKED], true);
    }

    public function tokenMatches(SmStudentTakeOnlineExam $attempt, string $token): bool
    {
        if (!$this->attemptColumnsReady() || empty($attempt->attempt_token) || $token === '') {
            return false;
        }

        return hash_equals((string) $attempt->attempt_token, $token);
    }

    private function closeForViolationLimit(SmOnlineExam $exam, SmStudentTakeOnlineExam $attempt): array
    {
        if ($exam->securityViolationAction() === SmOnlineExam::SECURITY_ACTION_LOCK) {
            $this->lockAttempt($attempt);
        } else {
            $this->submitFromSavedAnswers($exam, $attempt);
        }

        $attempt->refresh();

        return [
            'action' => $attempt->security_status === self::STATUS_LOCKED ? 'lock' : 'submit',
            'redirect' => $this->closeRedirect($exam, $attempt),
        ];
    }

    private function countReturnIfLeft(SmOnlineExam $exam, SmStudentTakeOnlineExam $attempt): void
    {
        $leftAt = $attempt->leave_started_at ?: $attempt->last_heartbeat_at;
        if (!$leftAt) {
            return;
        }

        $awaySeconds = Carbon::parse($leftAt)->diffInSeconds(now());
        $stale = !empty($attempt->leave_started_at) || $awaySeconds >= self::HEARTBEAT_STALE_SECONDS;
        if (!$stale) {
            return;
        }

        $this->recordViolation(
            $exam,
            $attempt,
            (string) $attempt->attempt_token,
            !empty($attempt->leave_started_at) ? SmOnlineExamViolation::EVENT_PAGE_LEAVE : SmOnlineExamViolation::EVENT_HEARTBEAT_GAP,
            'Returned to the exam after leaving the page'
        );
    }

    private function eventCounts(SmOnlineExam $exam, string $eventType): bool
    {
        if (in_array($eventType, [SmOnlineExamViolation::EVENT_TAB_HIDDEN, SmOnlineExamViolation::EVENT_PAGE_LEAVE, SmOnlineExamViolation::EVENT_HEARTBEAT_GAP], true)) {
            return (int) ($exam->security_count_tab_hidden ?? 1) === 1;
        }
        if ($eventType === SmOnlineExamViolation::EVENT_FOCUS_LOST) {
            return (int) ($exam->security_count_focus_lost ?? 1) === 1;
        }
        if (in_array($eventType, [
            SmOnlineExamViolation::EVENT_COPY,
            SmOnlineExamViolation::EVENT_CUT,
            SmOnlineExamViolation::EVENT_PASTE,
            SmOnlineExamViolation::EVENT_CONTEXT_MENU,
        ], true)) {
            return (int) ($exam->security_count_copy_paste ?? 1) === 1;
        }

        return false;
    }

    private function storeViolation(SmOnlineExam $exam, SmStudentTakeOnlineExam $attempt, string $eventType, ?string $details): void
    {
        if (!Schema::hasTable('sm_online_exam_violations')) {
            return;
        }

        SmOnlineExamViolation::create([
            'online_exam_id' => $exam->id,
            'student_id' => $attempt->student_id,
            'record_id' => $attempt->record_id,
            'take_online_exam_id' => $attempt->id,
            'attempt_token' => $attempt->attempt_token,
            'event_type' => $eventType,
            'warning_number' => (int) $attempt->violation_count,
            'details' => $details,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255, ''),
            'school_id' => $attempt->school_id,
            'academic_id' => $attempt->academic_id,
            'un_academic_id' => $attempt->un_academic_id ?? null,
        ]);
    }

    private function rememberQuestionOrder(SmOnlineExam $exam, ?SmStudentTakeOnlineExam $attempt): void
    {
        if (!$attempt || !Schema::hasColumn('sm_student_take_online_exams', 'question_order')) {
            return;
        }
        if (!empty($attempt->question_order)) {
            return;
        }

        $ids = \App\SmOnlineExamQuestionAssign::where('online_exam_id', $exam->id)
            ->where('school_id', $exam->school_id)
            ->orderByDesc('id')
            ->get(['id', 'question_bank_id'])
            ->unique('question_bank_id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $attempt->question_order = json_encode($this->questionOrderIds($exam, $attempt, $ids));
        $attempt->save();
    }

    private function questionOrderIds(SmOnlineExam $exam, ?SmStudentTakeOnlineExam $attempt, array $ids): array
    {
        $ids = array_values(array_map('intval', $ids));
        if ($attempt && !empty($attempt->question_order)) {
            $stored = json_decode((string) $attempt->question_order, true);
            if (is_array($stored) && $stored !== []) {
                $stored = array_values(array_map('intval', $stored));
                $missing = array_values(array_diff($ids, $stored));
                return array_values(array_merge(array_intersect($stored, $ids), $missing));
            }
        }

        if (!$exam->shuffleEnabled() || count($ids) < 2) {
            return $ids;
        }

        $seed = ($attempt && $attempt->attempt_token) ? (string) $attempt->attempt_token : ('exam-' . $exam->id);

        return $this->shuffledIds($ids, $seed, $exam->shuffleTimes());
    }

    private function shuffleOnce(array $ids, string $seed): array
    {
        $count = count($ids);
        for ($i = $count - 1; $i > 0; $i--) {
            $hash = hash('sha256', $seed . ':' . $i);
            $j = hexdec(substr($hash, 0, 8)) % ($i + 1);
            $tmp = $ids[$i];
            $ids[$i] = $ids[$j];
            $ids[$j] = $tmp;
        }

        return $ids;
    }

    private function studentRecordId(SmOnlineExam $exam, SmStudent $student): ?int
    {
        if (moduleStatusCheck('University')) {
            return optional($student->studentRecord)->id;
        }

        return studentRecords(null, $student->id)
            ->where('class_id', $exam->class_id)
            ->whereIn('section_id', $exam->sectionIds() ?: [0])
            ->value('id');
    }
}
