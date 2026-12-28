@extends('backEnd.master')

@section('title')
@lang('exam.view_result')
@endsection

@section('mainContent')
@php
    $user = Auth::user()->student;
    date_default_timezone_set($time_zone_setup->time_zone);
    $attemptService = app(\App\Services\OnlineExamAttemptService::class);
@endphp
<section class="sms-breadcrumb mb-20">
    <div class="container-fluid">
        <div class="row justify-content-between">
            <h1>@lang('exam.online_exam')</h1>
            <div class="bc-pages">
                <a href="{{route('dashboard')}}">@lang('common.dashboard')</a>
                <a href="#">@lang('exam.online_exam')</a>
                <a href="{{route('student_view_result')}}">@lang('exam.view_result')</a>
            </div>
        </div>
    </div>
</section>
<section class="admin-visitor-area up_admin_visitor">
    <div class="container-fluid p-0">
        <div class="row">

            <div class="col-lg-12">
                <div class="white-box">
                    <div class="row">
                        <div class="col-lg-4 no-gutters">
                            <div class="main-title">
                                <h3 class="mb-15">@lang('exam.online_exam_view_result')</h3>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-12">
                            @if ($result_views->isEmpty())
                                <p class="mb-0">@lang('exam.no_online_exam_result')</p>
                            @else
                            <x-table>
                            <table id="table_id" class="table" cellspacing="0" width="100%">

                                <thead>
                                    <tr>
                                        <th>@lang('common.title')</th>
                                        <th>@lang('common.time')</th>
                                        <th>@lang('exam.marks')</th>
                                        <th>@lang('reports.result')</th>
                                        <th>@lang('common.status')</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($result_views as $result_view)
                                        @php
                                            $exam = $result_view->onlineExam;
                                            $total_marks = 0;
                                            if ($exam) {
                                                foreach ($exam->assignQuestions as $assignQuestion) {
                                                    $total_marks += (float) optional($assignQuestion->questionBank)->marks;
                                                }
                                            }
                                            $obtained = $result_view->total_marks ?? 0;
                                            $percent = $total_marks > 0 ? ($obtained * 100 / $total_marks) : 0;
                                            $examEndsAt = $exam ? $attemptService->examEndsAt($exam) : null;
                                            $sortStamp = $examEndsAt ? $examEndsAt->timestamp : 0;
                                        @endphp
                                        <tr>
                                            <td>
                                                {{ $exam ? $exam->title : '' }}
                                                @if ($exam && $exam->subject)
                                                    <br><small>{{ $exam->subject->subject_name }}</small>
                                                @endif
                                            </td>
                                            <td data-order="{{ $sortStamp }}" data-sort="{{ $sortStamp }}">
                                                @if ($exam)
                                                    {{ $exam->date != '' ? dateConvert($exam->date) : '' }}
                                                    <br>@lang('common.time'):
                                                    {{ date('h:i A', strtotime($exam->start_time)) }}
                                                    -
                                                    {{ $examEndsAt ? $examEndsAt->format('h:i A') : date('h:i A', strtotime($exam->end_time)) }}
                                                @endif
                                            </td>
                                            <td data-order="{{ $obtained }}" data-sort="{{ $obtained }}">{{ $obtained }}/{{ $total_marks }}</td>
                                            <td>{{ $exam && $percent >= $exam->percentage ? __('exam.pass') : __('exam.fail') }}</td>
                                            <td>
                                                <x-drop-down>
                                                    @if ($exam && $attemptService->examHasEnded($exam))
                                                        <a class="dropdown-item modalLink" data-modal-size="modal-lg" title="@lang('exam.answer_script')" href="{{ route('student_answer_script', [$result_view->online_exam_id, $result_view->student_id]) }}">@lang('exam.answer_script')</a>
                                                        <a class="dropdown-item" href="{{ route('student-online-exam-question-view', [$result_view->online_exam_id]) }}">@lang('exam.view_question')</a>
                                                    @else
                                                        <span class="dropdown-item">@lang('exam.Wait_Till_Exam_Finish')</span>
                                                    @endif
                                                </x-drop-down>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </x-table>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
@include('backEnd.partials.data_table_js')
@push('script')
<script>
    $(function () {
        if (window.table) {
            window.table.order([1, 'desc']).draw();
        }
    });
</script>
@endpush
