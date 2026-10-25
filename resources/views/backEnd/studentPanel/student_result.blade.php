@extends('backEnd.master')
@section('title')
    @lang('reports.result')
@endsection

@push('css')
<style>
    @media screen and (max-width: 640px) {
        div.dt-buttons {
            display: none;
        }
    }

    .QA_section{
        margin-bottom: 50px
    }
</style>
@endpush
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('reports.result')</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    <a href="#">@lang('exam.examinations')</a>
                    <a href="{{ route('student_result') }}">@lang('reports.result')</a>
                </div>
            </div>
        </div>
    </section>

    <section class="student-details">
        @if(moduleStatusCheck('University'))
            {{-- @includeIf('university::exam.partials._exam_report') --}}
            @includeIf('university::exam.student_exam_tab')
        @else
        <div class="white-box">
            @if($records->isEmpty())
                <div class="alert alert-warning mb-0">
                    No class record found for the current academic year. Please contact the school admin.
                </div>
            @else
            @php
                $defaultTabKey = $records->search(function ($r) {
                    return (int) $r->is_default === 1;
                });
                if ($defaultTabKey === false) {
                    $defaultTabKey = 0;
                }
            @endphp
            <ul class="nav nav-tabs tabs_scroll_nav ml-0" role="tablist">

                @foreach ($records as $key => $record)
                    <li class="nav-item">
                        <a class="nav-link @if ($key === $defaultTabKey) active @endif " href="#tab{{ $key }}" role="tab"
                            data-toggle="tab">{{ @$record->class->class_name }} ({{ @$record->section->section_name }}) </a>
                    </li>
                @endforeach

            </ul>
            <div class="tab-content">
                @foreach ($records as $key => $record)
                    <div role="tabpanel" class="tab-pane mt-60 fade @if ($key === $defaultTabKey) active show @endif" id="tab{{ $key }}">
                        <div class="container-fluid p-0 ">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="no-search no-paginate no-table-info mb-2">
                                        @php $hasAnyResult = false; @endphp
                                        @foreach ($exam_terms as $exam)
                                            @php
                                                $today = date('Y-m-d H:i:s');
                                                $get_results = App\SmStudent::getExamResult(@$exam->id, @$record);
                                                $publishDate = @$exam->examSettings->publish_date;
                                                // Show when publish date is not configured, or already reached.
                                                $isPublished = empty($publishDate) || $publishDate <= $today;
                                            @endphp
                                            @if ($get_results)
                                                @php $hasAnyResult = true; @endphp
                                                <div class="main-title mt-5">
                                                    <h3 class="mb-0">{{ @$exam->title }}</h3>
                                                </div>
                                                @php
                                                    $grand_total = 0;
                                                    $grand_total_marks = 0;
                                                    $result = 0;
                                                    $temp_grade = [];
                                                    $total_gpa_point = 0;
                                                    $total_subject = count($get_results);
                                                    $optional_subject = 0;
                                                    $optional_gpa = 0;
                                                @endphp
                                                @if ($isPublished)
                                                    <x-table>
                                                        <table id="" class="table mb-5" cellspacing="0"
                                                            width="100%">
                                                            <thead>
                                                                <tr>
                                                                    <th>@lang('common.date')</th>
                                                                    <th>@lang('exam.subject_full_marks')</th>
                                                                    <th style="text-align: center">@lang('exam.obtained_marks')</th>
                                                                    @if (@generalSetting()->result_type == 'mark')
                                                                        <th style="text-align: center">@lang('exam.pass_fail')</th>
                                                                    @else
                                                                        <th style="text-align: center">@lang('exam.grade')</th>
                                                                        <th style="text-align: center">@lang('exam.gpa')</th>
                                                                    @endif
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($get_results as $mark)
                                                                    @php
                                                                        if (!is_null($optional_subject_setup) && !is_null($student_optional_subject)) {
                                                                            if ($mark->subject_id != @$student_optional_subject->subject_id) {
                                                                                $temp_grade[] = $mark->total_gpa_grade;
                                                                            }
                                                                        } else {
                                                                            $temp_grade[] = $mark->total_gpa_grade;
                                                                        }
                                                                        $total_gpa_point += $mark->total_gpa_point;
                                                                        if (!is_null(@$student_optional_subject)) {
                                                                            if (@$student_optional_subject->subject_id == $mark->subject->id && $mark->total_gpa_point < @$optional_subject_setup->gpa_above) {
                                                                                $total_gpa_point = $total_gpa_point - $mark->total_gpa_point;
                                                                            }
                                                                        }
                                                                        $temp_gpa[] = $mark->total_gpa_point;
                                                                        $resultClassId = optional($mark->studentRecord)->class_id ?? $record->class_id;
                                                                        $resultSectionId = optional($mark->studentRecord)->section_id ?? $record->section_id;
                                                                        $get_subject_marks = subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId);
                                                                        
                                                                        $subject_marks = App\SmStudent::fullMarksBySubject($exam->id, $mark->subject_id);
                                                                        $schedule_by_subject = App\SmStudent::scheduleBySubject($exam->id, $mark->subject_id, @$record);
                                                                        $result_subject = 0;
                                                                        if(@generalSetting()->result_type == 'mark'){
                                                                            $grand_total_marks += subject100PercentMark();
                                                                        }else{
                                                                            $grand_total_marks += $get_subject_marks;
                                                                        }
                                                                        if (@$mark->is_absent == 0) {
                                                                            if(@generalSetting()->result_type == 'mark'){
                                                                                $grand_total += @subjectPercentageMark(@$mark->total_marks, @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId));
                                                                            }else{
                                                                                $grand_total += @$mark->total_marks;
                                                                            }
                                                                            if ($mark->marks < @$subject_marks->pass_mark) {
                                                                                $result_subject++;
                                                                                $result++;
                                                                            }
                                                                        } else {
                                                                            $result_subject++;
                                                                            $result++;
                                                                        }
                                                                    @endphp
                                                                    <tr>
                                                                        <td>
                                                                            {{ !empty($schedule_by_subject->date) ? dateConvert($schedule_by_subject->date) : '' }}
                                                                        </td>
                                                                        <td>
                                                                            {{ @$mark->subject->subject_name }}
                                                                            @if (@generalSetting()->result_type == 'mark')
                                                                                ({{subject100PercentMark()}})
                                                                            @else
                                                                                ({{ @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId) }})
                                                                            @endif
                                                                        </td>
                                                                        <td>
                                                                            @if (@generalSetting()->result_type == 'mark')
                                                                                {{@subjectPercentageMark(@$mark->total_marks, @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId))}}
                                                                            @else
                                                                                {{@$mark->total_marks}}
                                                                            @endif
                                                                        </td>
                                                                        @if(@generalSetting()->result_type == 'mark')
                                                                            <td>
                                                                                @php
                                                                                    $totalMark = subjectPercentageMark(@$mark->total_marks, @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId));
                                                                                    $passMark = @$mark->subject->pass_mark;
                                                                                @endphp
                                                                                @if ($passMark <= $totalMark)
                                                                                    @lang('exam.pass')
                                                                                @else
                                                                                    @lang('exam.fail')
                                                                                @endif
                                                                            </td>
                                                                        @else
                                                                            <td>
                                                                                {{ @$mark->total_gpa_grade }}
                                                                            </td>
                                                                            <td>
                                                                                {{ number_format(@$mark->total_gpa_point, 2, '.', '') }}
                                                                            </td>
                                                                        @endif
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                            <tfoot>
                                                                <tr>
                                                                    <th></th>
                                                                    <th>@lang('exam.position'): {{getStudentMeritPosition($record->class_id, $record->section_id, $exam->id, $record->id)}}</th>
                                                                    <th>
                                                                        @lang('exam.grand_total'):
                                                                        {{ $grand_total }}/{{ $grand_total_marks }}
                                                                    </th>
                                                                    @if (@generalSetting()->result_type == 'mark')
                                                                        <th></th>
                                                                    @else
                                                                        <th>
                                                                            @lang('exam.grade'):
                                                                            @php
                                                                                $failGradeName = @$failgpaname->grade_name;
                                                                                if ($failGradeName && in_array($failGradeName, $temp_grade)) {
                                                                                    echo $failGradeName;
                                                                                } else {
                                                                                    $divisor = max(1, ($total_subject - $optional_subject));
                                                                                    $final_gpa_point = ($total_gpa_point - $optional_gpa) / $divisor;
                                                                                    $average_grade = 0;
                                                                                    $average_grade_max = 0;
                                                                                    if ($result == 0 && $grand_total_marks != 0) {
                                                                                        $gpa_point = number_format($final_gpa_point, 2, '.', '');
                                                                                        if ($gpa_point >= $maxgpa) {
                                                                                            $average_grade_max = App\SmMarksGrade::where('school_id', Auth::user()->school_id)
                                                                                                ->where('academic_id', getAcademicId())
                                                                                                ->where('from', '<=', $maxgpa)
                                                                                                ->where('up', '>=', $maxgpa)
                                                                                                ->first('grade_name');
                                                                                
                                                                                            echo @$average_grade_max->grade_name;
                                                                                        } else {
                                                                                            $average_grade = App\SmMarksGrade::where('school_id', Auth::user()->school_id)
                                                                                                ->where('academic_id', getAcademicId())
                                                                                                ->where('from', '<=', $final_gpa_point)
                                                                                                ->where('up', '>=', $final_gpa_point)
                                                                                                ->first('grade_name');
                                                                                            echo @$average_grade->grade_name;
                                                                                        }
                                                                                    } else {
                                                                                        echo $failGradeName;
                                                                                    }
                                                                                }
                                                                            @endphp
                                                                        </th>
                                                                        <th>
                                                                            @lang('exam.gpa')
                                                                            @php
                                                                                $divisor = max(1, ($total_subject - $optional_subject));
                                                                                $final_gpa_point = ($total_gpa_point - $optional_gpa) / $divisor;
                                                                                $float_final_gpa_point = number_format($final_gpa_point, 2);
                                                                                if ($maxgpa && $float_final_gpa_point >= $maxgpa) {
                                                                                    echo $maxgpa;
                                                                                } else {
                                                                                    echo $float_final_gpa_point;
                                                                                }
                                                                            @endphp
                                                                        </th>
                                                                    @endif
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                    </x-table>
                                                @else
                                                    <div class="alert alert-info mt-2">
                                                        Result for {{ @$exam->title }} will be available after {{ dateConvert($publishDate) }}.
                                                    </div>
                                                @endif
                                            @endif
                                        @endforeach
                                        @if (!$hasAnyResult)
                                            <div class="alert alert-info mb-0 mt-3">
                                                No exam results found for this class yet.
                                            </div>
                                        @endif
                                    </div>

                                </div>
                            </div>
                        </div>

                    </div>
                @endforeach
            </div>
            @endif
        </div>
        @endif
    </section>
@endsection
{{-- @include('backEnd.partials.data_table_js') --}}