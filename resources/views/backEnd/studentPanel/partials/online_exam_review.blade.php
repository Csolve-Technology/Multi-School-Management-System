@php
    $online_exam = $online_exam ?? optional($take_online_exam)->onlineExam;
    $assigned_questions = $assigned_questions ?? collect();
    $student_answers = $student_answers ?? collect();
    $attemptService = app(\App\Services\OnlineExamAttemptService::class);
    $attemptService->applySchoolTimezone((int) ($online_exam->school_id ?? Auth::user()->school_id));
    $examEndsAt = $online_exam ? $attemptService->examEndsAt($online_exam) : null;
    $totalMarks = 0;
    foreach ($assigned_questions as $assignedQuestion) {
        $totalMarks += (float) optional($assignedQuestion->questionBank)->marks;
    }
    $obtainedMarks = $take_online_exam->total_marks;
    $percentage = $totalMarks > 0 ? ((float) $obtainedMarks * 100 / $totalMarks) : 0;
    $passed = $online_exam && $percentage >= (float) $online_exam->percentage;
@endphp

<div class="online-exam-review">
    <div class="mb-20">
        <h3>{{ $online_exam->title ?? '' }}</h3>
        <p class="mb-1"><strong>@lang('common.subject'):</strong> {{ optional($online_exam->subject)->subject_name }}</p>
        <p class="mb-1"><strong>@lang('common.date'):</strong> {{ !empty($online_exam->date) ? dateConvert($online_exam->date) : '' }}</p>
        <p class="mb-1"><strong>@lang('common.time'):</strong>
            {{ !empty($online_exam->start_time) ? date('h:i A', strtotime($online_exam->start_time)) : '' }}
            -
            {{ $examEndsAt ? $examEndsAt->format('h:i A') : '' }}
        </p>
        <p class="mb-1"><strong>@lang('exam.obtained_marks'):</strong> {{ $obtainedMarks ?? 0 }} / {{ $totalMarks }}</p>
        <p class="mb-0"><strong>@lang('reports.result'):</strong> {{ $passed ? __('exam.pass') : __('exam.fail') }}</p>
    </div>

    @forelse ($assigned_questions as $index => $assignedQuestion)
        @php
            $question = $assignedQuestion->questionBank;
            $answers = collect($student_answers->get($assignedQuestion->question_bank_id, []));
            $firstAnswer = $answers->first();
            $selectedIds = $answers->pluck('user_answer')->map(function ($value) {
                return (int) $value;
            })->filter()->values()->all();
            $obtained = $answers->max('obtain_marks');
            $answered = $answers->isNotEmpty() && $answers->contains(function ($answer) {
                return $answer->user_answer !== null && $answer->user_answer !== '';
            });
        @endphp
        @if ($question)
            <div class="border rounded p-3 mb-15">
                <div class="d-flex justify-content-between">
                    <h5 class="mb-10">{{ $index + 1 }}. {{ $question->question }}</h5>
                    <strong>{{ $obtained ?? 0 }} / {{ $question->marks }}</strong>
                </div>

                @if ($question->type === 'MI' && !empty($question->question_image))
                    <div class="mb-10">
                        <img src="{{ asset($question->question_image) }}" alt="" style="max-width:100%;height:auto;">
                    </div>
                @endif

                @if (in_array($question->type, ['M', 'MI'], true))
                    @foreach ($question->questionMu as $option)
                        @php
                            $isSelected = in_array((int) $option->id, $selectedIds, true);
                            $isCorrect = (int) $option->status === 1;
                        @endphp
                        <div class="mb-5">
                            @if ($question->type === 'MI')
                                <img src="{{ asset($option->title) }}" alt="" style="max-width:120px;height:auto;">
                            @else
                                <span>{{ $option->title }}</span>
                            @endif
                            @if ($isSelected)
                                <span class="badge badge-primary ml-5">@lang('exam.your_answer')</span>
                            @endif
                            @if ($isCorrect)
                                <span class="badge badge-success ml-5">@lang('exam.currect_answer')</span>
                            @endif
                        </div>
                    @endforeach
                    @if (!$answered)
                        <p class="mb-0 mt-10">@lang('exam.not_answered')</p>
                    @endif
                @elseif ($question->type === 'T')
                    <p class="mb-1"><strong>@lang('exam.your_answer'):</strong>
                        @if (!$answered)
                            @lang('exam.not_answered')
                        @else
                            {{ $firstAnswer->user_answer === 'T' ? __('exam.true') : __('exam.FALSE') }}
                        @endif
                    </p>
                    <p class="mb-0"><strong>@lang('exam.currect_answer'):</strong>
                        {{ $question->trueFalse === 'T' ? __('exam.true') : __('exam.FALSE') }}
                    </p>
                @else
                    <p class="mb-1"><strong>@lang('exam.your_answer'):</strong>
                        {{ $answered ? $firstAnswer->user_answer : __('exam.not_answered') }}
                    </p>
                    <p class="mb-0"><strong>@lang('exam.currect_answer'):</strong> {{ $question->suitable_words }}</p>
                @endif
            </div>
        @endif
    @empty
        <p>@lang('common.no_data_found')</p>
    @endforelse
</div>
