<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Middleware\FeesDueCheckMiddleware;
use App\Services\OnlineExamAttemptService;
use App\SmOnlineExam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OnlineExamShareController extends Controller
{
    public function open(Request $request, string $token)
    {
        if (!Auth::check()) {
            session(['url.intended' => $request->fullUrl()]);

            return redirect()->route('login');
        }

        $exam = SmOnlineExam::withoutGlobalScopes()
            ->where('share_token', $token)
            ->where('active_status', 1)
            ->first();

        if (!$exam) {
            return $this->message(__('exam.exam_not_available'), 404);
        }

        if ((int) Auth::user()->role_id !== 2) {
            return $this->message(__('exam.exam_link_students_only'), 403);
        }

        $feesAllowed = false;
        $feesResponse = app(FeesDueCheckMiddleware::class)->handle($request, function () use (&$feesAllowed) {
            $feesAllowed = true;

            return response('');
        });
        if (!$feesAllowed) {
            return $feesResponse;
        }

        if ((int) Auth::user()->school_id !== (int) $exam->school_id) {
            return $this->message(__('exam.exam_link_access_denied'), 403);
        }

        $student = Auth::user()->student;
        if (!$student) {
            return $this->message(__('exam.exam_link_access_denied'), 403);
        }

        $examAcademicId = moduleStatusCheck('University')
            ? (int) ($exam->un_academic_id ?: $exam->academic_id)
            : (int) $exam->academic_id;
        if ($examAcademicId && $examAcademicId !== (int) getAcademicId()) {
            return $this->message(__('exam.exam_link_access_denied'), 403);
        }

        $attemptService = app(OnlineExamAttemptService::class);
        $attemptService->applySchoolTimezone((int) $exam->school_id);

        if (!$this->studentBelongsToExam($exam, $student, $attemptService)) {
            return $this->message(__('exam.exam_link_access_denied'), 403);
        }

        if ((int) $exam->status !== 1) {
            $message = (int) $exam->status === 3
                ? __('exam.exam_link_closed')
                : __('exam.exam_link_not_active');

            return $this->message($message, 200, $exam);
        }

        $now = now();
        if ($now->lt($attemptService->examStartsAt($exam))) {
            return $this->message(__('exam.exam_not_started'), 200, $exam);
        }
        if ($now->gt($attemptService->examEndsAt($exam))) {
            $attempt = $attemptService->findAttempt((int) $exam->id, (int) $student->id);
            if ($attemptService->submitIfExpired($exam, $attempt)) {
                $attempt->refresh();
            }

            return $this->message(__('exam.exam_time_finished'), 200, $exam);
        }

        $blockReason = $attemptService->entryBlockReason($exam, $student);
        if ($blockReason) {
            return $this->message($blockReason, 200, $exam);
        }

        $takeRoute = moduleStatusCheck('OnlineExam') ? 'om-take_online_exam' : 'take_online_exam';
        $takeUrl = route($takeRoute, [$exam->id]);

        if (!empty($exam->exam_code) && !session('online_exam_code_ok_' . $exam->id)) {
            return response()->view('backEnd.studentPanel.shared_online_exam', [
                'exam' => $exam,
                'message' => null,
                'needsCode' => true,
                'takeUrl' => $takeUrl,
            ]);
        }

        return redirect()->to($takeUrl);
    }

    private function studentBelongsToExam(SmOnlineExam $exam, $student, OnlineExamAttemptService $attemptService): bool
    {
        $status = $exam->status;
        $exam->status = 1;
        $allowed = $attemptService->studentCanTake($exam, $student);
        $exam->status = $status;

        return $allowed;
    }

    private function message(string $message, int $status, ?SmOnlineExam $exam = null)
    {
        return response()->view('backEnd.studentPanel.shared_online_exam', [
            'exam' => $exam,
            'message' => $message,
            'needsCode' => false,
            'takeUrl' => null,
        ], $status);
    }
}
