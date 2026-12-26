@if ($records->isEmpty())
    <div class="sr-empty">@lang('exam.no_class_record')</div>
@else
    @php
        $defaultTabKey = $records->search(function ($r) {
            return (int) $r->is_default === 1;
        });
        if ($defaultTabKey === false) {
            $defaultTabKey = 0;
        }
    @endphp
    @if ($records->count() > 1)
        <ul class="nav sr-class-tabs" role="tablist">
            @foreach ($records as $key => $record)
                <li class="nav-item">
                    <a class="nav-link @if ($key === $defaultTabKey) active @endif" href="#result-class-{{ $key }}" role="tab"
                        data-toggle="tab">{{ @$record->class->class_name }} ({{ @$record->section->section_name }})</a>
                </li>
            @endforeach
        </ul>
    @endif
    <div class="tab-content">
        @foreach ($records as $key => $record)
            <div role="tabpanel" class="tab-pane fade @if ($key === $defaultTabKey) active show @endif" id="result-class-{{ $key }}">
                @php $hasAnyResult = false; @endphp
                @foreach ($exam_terms as $exam)
                    @php
                        $today = date('Y-m-d H:i:s');
                        $get_results = App\SmStudent::getExamResult(@$exam->id, @$record);
                        $publishDate = @$exam->examSettings->publish_date;
                        $isPublished = empty($publishDate) || $publishDate <= $today;
                    @endphp
                    @if ($get_results)
                        @php $hasAnyResult = true; @endphp
                        @php
                            $grand_total = 0;
                            $grand_total_marks = 0;
                            $result = 0;
                            $temp_grade = [];
                            $total_gpa_point = 0;
                            $total_subject = count($get_results);
                            $optional_subject = 0;
                            $optional_gpa = 0;
                            $meritPosition = getStudentMeritPosition($record->class_id, $record->section_id, $exam->id, $record->id);
                        @endphp
                        @if ($isPublished)
                            <article class="sr-exam-card">
                                <div class="sr-exam-head">
                                    <div>
                                        <p class="sr-kicker">{{ optional($record->class)->class_name }} ({{ optional($record->section)->section_name }})</p>
                                        <h3>{{ @$exam->title }}</h3>
                                    </div>
                                    <div class="sr-rank-badge">
                                        <span>@lang('reports.roster_rank')</span>
                                        <strong>{{ $meritPosition !== '' && $meritPosition !== false ? $meritPosition : '—' }}</strong>
                                    </div>
                                </div>
                                <div class="sr-table-wrap">
                                    <table class="sr-table">
                                        <thead>
                                            <tr>
                                                <th>@lang('exam.subject_full_marks')</th>
                                                <th>@lang('exam.obtained_marks')</th>
                                                @if (@generalSetting()->result_type == 'mark')
                                                    <th>@lang('exam.pass_fail')</th>
                                                @else
                                                    <th>@lang('exam.grade')</th>
                                                    <th>@lang('exam.gpa')</th>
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
                                                    $result_subject = 0;
                                                    if (@generalSetting()->result_type == 'mark') {
                                                        $grand_total_marks += subject100PercentMark();
                                                    } else {
                                                        $grand_total_marks += $get_subject_marks;
                                                    }
                                                    if (@$mark->is_absent == 0) {
                                                        if (@generalSetting()->result_type == 'mark') {
                                                            $grand_total += @subjectPercentageMark(@$mark->total_marks, @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId));
                                                        } else {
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
                                                    $passed = null;
                                                    if (@generalSetting()->result_type == 'mark') {
                                                        $totalMark = subjectPercentageMark(@$mark->total_marks, @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId));
                                                        $passMark = @$mark->subject->pass_mark;
                                                        $passed = $passMark <= $totalMark;
                                                    }
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <strong>{{ @$mark->subject->subject_name }}</strong>
                                                        <small>
                                                            @if (@generalSetting()->result_type == 'mark')
                                                                ({{ subject100PercentMark() }})
                                                            @else
                                                                ({{ @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId) }})
                                                            @endif
                                                        </small>
                                                    </td>
                                                    <td>
                                                        @if (@generalSetting()->result_type == 'mark')
                                                            {{ @subjectPercentageMark(@$mark->total_marks, @subjectFullMark($mark->exam_type_id, $mark->subject_id, $resultClassId, $resultSectionId)) }}
                                                        @else
                                                            {{ @$mark->total_marks }}
                                                        @endif
                                                    </td>
                                                    @if (@generalSetting()->result_type == 'mark')
                                                        <td>
                                                            <span class="sr-status {{ $passed ? 'is-pass' : 'is-fail' }}">
                                                                @if ($passed)
                                                                    @lang('exam.pass')
                                                                @else
                                                                    @lang('exam.fail')
                                                                @endif
                                                            </span>
                                                        </td>
                                                    @else
                                                        <td>{{ @$mark->total_gpa_grade }}</td>
                                                        <td>{{ number_format(@$mark->total_gpa_point, 2, '.', '') }}</td>
                                                    @endif
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                @php
                                    $averageMark = $total_subject > 0 ? $grand_total / $total_subject : 0;
                                @endphp
                                <div class="sr-exam-foot">
                                    <div>
                                        <span>@lang('exam.grand_total')</span>
                                        <strong>{{ $grand_total }}/{{ $grand_total_marks }}</strong>
                                    </div>
                                    <div>
                                        <span>@lang('exam.average')</span>
                                        <strong>{{ number_format($averageMark, 2, '.', '') }}</strong>
                                    </div>
                                    @if (@generalSetting()->result_type == 'mark')
                                        <div>
                                            <span>@lang('exam.pass_fail')</span>
                                            <strong class="{{ $result == 0 ? 'is-pass' : 'is-fail' }}">
                                                {{ $result == 0 ? __('exam.pass') : __('exam.fail') }}
                                            </strong>
                                        </div>
                                    @else
                                        <div>
                                            <span>@lang('exam.grade')</span>
                                            <strong>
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
                                            </strong>
                                        </div>
                                        <div>
                                            <span>@lang('exam.gpa')</span>
                                            <strong>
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
                                            </strong>
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @else
                            <div class="sr-empty">
                                @lang('exam.result_not_published', ['exam' => @$exam->title, 'date' => dateConvert($publishDate)])
                            </div>
                        @endif
                    @endif
                @endforeach
                @if (!$hasAnyResult)
                    <div class="sr-empty">@lang('exam.no_exam_results')</div>
                @endif
            </div>
        @endforeach
    </div>
@endif
