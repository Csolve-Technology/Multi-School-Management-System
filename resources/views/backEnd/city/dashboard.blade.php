@extends('backEnd.master')
@section('title')
    City Education Office
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6">
                    <h1>City Education Office Dashboard</h1>
                </div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="{{ route('city.schools') }}" class="primary-btn small fix-gr-bg">Schools</a>
                    <a href="{{ route('city.export', ['date' => $date, 'academic_year' => $academicYear, 'exam_term' => $examTerm]) }}" class="primary-btn small fix-gr-bg">Export CSV</a>
                    <a href="{{ route('city.audit') }}" class="primary-btn small fix-gr-bg">Break-glass audit</a>
                </div>
            </div>
        </div>
    </section>

    @if(!empty($usingLatestFallback))
        <div class="alert alert-info">
            No snapshot for <strong>{{ $date }}</strong>. Showing the latest stored metrics per school.
            Run <code>php artisan city:aggregate-metrics --date={{ $date }}</code> to fill this date.
        </div>
    @endif

    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box mb-20">
                <form method="GET" action="{{ route('city.dashboard') }}" class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-10">
                        <div class="primary_input">
                            <label class="primary_input_label">Metrics date</label>
                            <input class="primary-input form-control" type="date" name="date" value="{{ $date }}">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <div class="primary_input">
                            <label class="primary_input_label">Academic year</label>
                            <select class="primary-input form-control" name="academic_year">
                                <option value="">Each school’s current year</option>
                                @foreach($academicYearOptions as $year)
                                    <option value="{{ $year }}" {{ (string)$academicYear === (string)$year ? 'selected' : '' }}>{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <div class="primary_input">
                            <label class="primary_input_label">Exam term</label>
                            <select class="primary-input form-control" name="exam_term">
                                <option value="">Latest term with results</option>
                                @foreach($examTermOptions as $term)
                                    <option value="{{ $term }}" {{ (string)$examTerm === (string)$term ? 'selected' : '' }}>{{ $term }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <button type="submit" class="primary-btn small fix-gr-bg">Apply</button>
                    </div>
                </form>
            </div>

            <div class="row">
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['schools'] }}</h3>
                        <p>Schools</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['students_active'] }}</h3>
                        <p>Active students</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['teachers_total'] }}</h3>
                        <p>Teachers</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['staff_total'] }}</h3>
                        <p>Other staff</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['attendance_rate'] !== null ? $totals['attendance_rate'].'%' : '—' }}</h3>
                        <p>Attendance (day)</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['attendance_7d_rate'] !== null ? $totals['attendance_7d_rate'].'%' : '—' }}</h3>
                        <p>Attendance (7-day)</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['avg_gpa'] !== null ? number_format($totals['avg_gpa'], 2) : '—' }}</h3>
                        <p>Avg GPA</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['avg_marks_percent'] !== null ? number_format($totals['avg_marks_percent'], 1).'%' : '—' }}</h3>
                        <p>Avg marks</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['exams_pass_rate'] !== null ? number_format($totals['exams_pass_rate'], 1).'%' : '—' }}</h3>
                        <p>Pass rate</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $totals['promotion_rate'] !== null ? number_format($totals['promotion_rate'], 1).'%' : '—' }}</h3>
                        <p>Promotion rate</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ number_format($totals['fees_collected_mtd'], 2) }}</h3>
                        <p>Fees collected (MTD)</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ number_format($totals['fees_due'], 2) }}</h3>
                        <p>Fees due</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by result</p>
                        <h4>{{ $glance['result']['school'] ?? '—' }}</h4>
                        <small>{{ isset($glance['result']['value']) ? number_format($glance['result']['value'], 2).' GPA' : '' }}</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by promotion</p>
                        <h4>{{ $glance['promotion']['school'] ?? '—' }}</h4>
                        <small>{{ isset($glance['promotion']['value']) ? number_format($glance['promotion']['value'], 1).'%' : '' }}</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by attendance</p>
                        <h4>{{ $glance['attendance']['school'] ?? '—' }}</h4>
                        <small>{{ isset($glance['attendance']['value']) ? $glance['attendance']['value'].'%' : '' }}</small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by enrolment</p>
                        <h4>{{ $glance['size']['school'] ?? '—' }}</h4>
                        <small>{{ isset($glance['size']['value']) ? $glance['size']['value'].' students' : '' }}</small>
                    </div>
                </div>
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">School comparison</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>School</th>
                                        <th>Students</th>
                                        <th>Teachers</th>
                                        <th>Staff</th>
                                        <th>Ratio</th>
                                        <th>Attendance</th>
                                        <th>Avg result</th>
                                        <th>Pass rate</th>
                                        <th>Result rank</th>
                                        <th>Promotion</th>
                                        <th>Promo rank</th>
                                        <th>Fees MTD / due</th>
                                        <th>Status</th>
                                        <th>Break-glass</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($metrics as $m)
                                        @php
                                            $exam = $examBySchool->get($m->school_id);
                                            $promo = $promoBySchool->get($m->school_id);
                                            $hasExam = $exam && $exam->hasResults();
                                            $hasPromo = $promo && $promo->hasData();
                                            $flags = [];
                                            if ($m->attendanceBelowThreshold()) { $flags[] = 'Attendance < 80%'; }
                                            if (!$hasExam) { $flags[] = 'No exam data'; }
                                            elseif ($exam->exams_pass_rate !== null && $exam->exams_pass_rate < 50) { $flags[] = 'Pass rate < 50%'; }
                                            if ($hasPromo && $promo->promotion_rate < 70) { $flags[] = 'Promotion < 70%'; }
                                        @endphp
                                        <tr @if($flags) class="table-warning" @endif>
                                            <td>
                                                <a href="{{ route('city.schools.show', ['schoolId' => $m->school_id, 'date' => $date, 'academic_year' => $academicYear, 'exam_term' => $examTerm]) }}">
                                                    {{ optional($m->school)->school_name }}
                                                </a>
                                                @if(optional($m->school)->domain)
                                                    <br><small>{{ $m->school->domain }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $m->students_active }} / {{ $m->students_total }}</td>
                                            <td>{{ $m->teachers_total }}</td>
                                            <td>{{ $m->staff_total }}</td>
                                            <td>{{ $m->studentTeacherRatio() !== null ? $m->studentTeacherRatio().' : 1' : '—' }}</td>
                                            <td>
                                                @if($m->attendance_total)
                                                    {{ $m->attendanceRate() }}%
                                                    @if($m->attendance_7d_total)
                                                        <br><small>7d {{ $m->attendance7dRate() }}%</small>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                @if($hasExam)
                                                    {{ number_format($exam->avg_gpa, 2) }} GPA
                                                    @if($exam->avg_marks_percent !== null)
                                                        <br><small>{{ number_format($exam->avg_marks_percent, 1) }}%</small>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>{{ $hasExam && $exam->exams_pass_rate !== null ? number_format($exam->exams_pass_rate, 1).'%' : '—' }}</td>
                                            <td>{{ $ranks['result'][$m->school_id] ?? '—' }}</td>
                                            <td>{{ $hasPromo && $promo->promotion_rate !== null ? number_format($promo->promotion_rate, 1).'%' : '—' }}</td>
                                            <td>{{ $ranks['promotion'][$m->school_id] ?? '—' }}</td>
                                            <td>
                                                {{ number_format($feesMtdBySchool[$m->school_id] ?? 0, 2) }}
                                                <br><small>due {{ number_format($m->fees_due, 2) }}</small>
                                            </td>
                                            <td>
                                                @forelse($flags as $flag)
                                                    <small>{{ $flag }}</small>@if(!$loop->last)<br>@endif
                                                @empty
                                                    —
                                                @endforelse
                                            </td>
                                            <td>
                                                @include('backEnd.city.partials.break_glass_enter_modal', [
                                                    'breakGlassSchoolId' => $m->school_id,
                                                    'breakGlassSchoolName' => optional($m->school)->school_name,
                                                ])
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="14">
                                                No metrics yet. Run:
                                                <code>php artisan city:aggregate-metrics</code>
                                                after schools are onboarded.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-20">
                @foreach(['result' => 'Result (GPA)', 'promotion' => 'Promotion', 'attendance' => 'Attendance', 'students' => 'Enrolment', 'teachers' => 'Teachers'] as $key => $label)
                    <div class="col-lg-4 col-md-6 mb-20">
                        <div class="white-box">
                            <h5 class="mb-15">{{ $label }}</h5>
                            <p class="mb-5"><strong>Top</strong></p>
                            <ol class="pl-20 mb-15">
                                @forelse($rankBoards[$key]['top'] as $row)
                                    <li>#{{ $row['rank'] }} {{ $row['school'] }} — {{ $row['value'] }}</li>
                                @empty
                                    <li>—</li>
                                @endforelse
                            </ol>
                            <p class="mb-5"><strong>Bottom</strong></p>
                            <ol class="pl-20 mb-0">
                                @forelse($rankBoards[$key]['bottom'] as $row)
                                    <li>#{{ $row['rank'] }} {{ $row['school'] }} — {{ $row['value'] }}</li>
                                @empty
                                    <li>—</li>
                                @endforelse
                            </ol>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">City top 5 students (selected exam term)</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Student</th>
                                        <th>Admission no</th>
                                        <th>School</th>
                                        <th>Class</th>
                                        <th>GPA</th>
                                        <th>Total marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($cityTop5 as $i => $row)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $row->student_name }}</td>
                                            <td>{{ $row->admission_no ?: '—' }}</td>
                                            <td>{{ optional($row->school)->school_name }}</td>
                                            <td>{{ $row->class_name }}{{ $row->section_name ? ' / '.$row->section_name : '' }}</td>
                                            <td>{{ number_format($row->gpa, 2) }}</td>
                                            <td>{{ number_format($row->total_mark, 1) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7">No exam snapshots yet. Run <code>php artisan city:aggregate-metrics</code>.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">Last 30 days (city totals)</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Active students</th>
                                        <th>Teachers</th>
                                        <th>Other staff</th>
                                        <th>Attendance</th>
                                        <th>Fees collected</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($trend as $row)
                                        <tr>
                                            <td>{{ \Carbon\Carbon::parse($row->metric_date)->toDateString() }}</td>
                                            <td>{{ $row->students_active }}</td>
                                            <td>{{ $row->teachers_total }}</td>
                                            <td>{{ $row->staff_total }}</td>
                                            <td>
                                                @if($row->attendance_total)
                                                    {{ round(($row->attendance_present / $row->attendance_total) * 100, 1) }}%
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>{{ number_format($row->fees_collected, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6">
                                                No trend yet. Backfill with
                                                <code>php artisan city:aggregate-metrics --days=30</code>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
