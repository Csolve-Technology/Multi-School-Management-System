@php
    $violationRows = $violations ?? collect();
    $attempt = $take_online_exam ?? $online_take_exam_mark ?? null;
    $exam = $online_exam_info ?? $online_exam_question ?? null;
    $canReviewLock = $exam
        && $attempt
        && $exam->securityViolationAction() === \App\SmOnlineExam::SECURITY_ACTION_LOCK
        && $attempt->security_status === 'locked'
        && (int) $attempt->student_done !== 1;
    $examEnded = $exam ? app(\App\Services\OnlineExamAttemptService::class)->examHasEnded($exam) : false;
@endphp
<div class="white-box mb-30">
    <div class="row">
        <div class="col-lg-12">
            <div class="main-title">
                <h3 class="mb-20">@lang('exam.exam_violation_log')</h3>
            </div>
            @if ($canReviewLock)
                <p class="mb-15">@lang('exam.exam_attempt_locked')</p>
                <div class="d-flex flex-wrap mb-20">
                    @if (!$examEnded)
                        <form method="POST" action="{{ route('online_exam_attempt_unlock') }}" class="mr-10 mb-10">
                            @csrf
                            <input type="hidden" name="online_exam_id" value="{{ $exam->id }}">
                            <input type="hidden" name="student_id" value="{{ $attempt->student_id }}">
                            <button type="submit" class="primary-btn small fix-gr-bg">@lang('exam.exam_attempt_unlock')</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('online_exam_attempt_submit_locked') }}" class="mb-10">
                        @csrf
                        <input type="hidden" name="online_exam_id" value="{{ $exam->id }}">
                        <input type="hidden" name="student_id" value="{{ $attempt->student_id }}">
                        <button type="submit" class="primary-btn small bg-warning text-white border-0">@lang('exam.exam_attempt_submit_locked')</button>
                    </form>
                </div>
            @endif
            <div class="table-responsive">
                <table class="table school-table-style" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>@lang('exam.exam_violation_time')</th>
                            <th>@lang('exam.exam_violation_event')</th>
                            <th>@lang('exam.exam_violation_warning')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($violationRows as $violation)
                            <tr>
                                <td>{{ optional($violation->created_at)->format('Y-m-d H:i:s') }}</td>
                                <td>@lang('exam.exam_event_' . $violation->event_type . '_short')</td>
                                <td>{{ (int) $violation->warning_number }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-3">@lang('exam.exam_violation_none')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
