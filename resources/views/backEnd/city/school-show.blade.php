@extends('backEnd.master')
@section('title')
    {{ $school->school_name }}
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6">
                    <h1>{{ $school->school_name }}</h1>
                    <p class="mb-0">{{ $school->domain }} @if($school->organization) · {{ $school->organization->name }} @endif</p>
                </div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="{{ route('city.dashboard', ['date' => $date, 'academic_year' => $academicYear, 'exam_term' => $examTerm]) }}" class="primary-btn small fix-gr-bg">Dashboard</a>
                    <a href="{{ route('city.schools') }}" class="primary-btn small fix-gr-bg">All schools</a>
                    @if(!empty($canManage) && userPermission('city.schools.configure') && (int)$school->id !== cityPlatformSchoolId())
                        <a href="{{ route('city.schools.configure', $school->id) }}" class="primary-btn small tr-bg">Edit</a>
                    @endif
                    @include('backEnd.city.partials.school_delete_modal', ['school' => $school, 'canManage' => $canManage ?? false, 'studentCount' => $studentCount ?? 0])
                    @include('backEnd.city.partials.break_glass_enter_modal', [
                        'breakGlassSchoolId' => $school->id,
                        'breakGlassSchoolName' => $school->school_name,
                    ])
                </div>
            </div>
        </div>
    </section>

    @if(session('onboarded_credentials'))
        <div class="alert alert-success">
            <strong>School admin login (shown once):</strong>
            {{ session('onboarded_credentials')['email'] }}
            / {{ session('onboarded_credentials')['password'] }}
            @if(!empty(session('onboarded_credentials')['domain']))
                · domain {{ session('onboarded_credentials')['domain'] }}
            @endif
        </div>
    @endif

    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box mb-20">
                <form method="GET" action="{{ route('city.schools.show', $school->id) }}" class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-10">
                        <label class="primary_input_label">Metrics date</label>
                        <input class="primary-input form-control" type="date" name="date" value="{{ $date }}">
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <label class="primary_input_label">Academic year</label>
                        <select class="primary-input form-control" name="academic_year">
                            <option value="">Current year</option>
                            @foreach($academicYearOptions as $year)
                                <option value="{{ $year }}" {{ (string)$academicYear === (string)$year ? 'selected' : '' }}>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <label class="primary_input_label">Exam term</label>
                        <select class="primary-input form-control" name="exam_term">
                            <option value="">Latest term with results</option>
                            @foreach($examTermOptions as $term)
                                <option value="{{ $term }}" {{ (string)$examTerm === (string)$term ? 'selected' : '' }}>{{ $term }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <button type="submit" class="primary-btn small fix-gr-bg">Apply</button>
                    </div>
                </form>
            </div>

            <div class="row">
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $daily->students_active ?? '—' }}</h3>
                        <p>Active students</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $daily && $daily->studentTeacherRatio() !== null ? $daily->studentTeacherRatio().' : 1' : '—' }}</h3>
                        <p>Student–teacher</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $daily && $daily->attendanceRate() !== null ? $daily->attendanceRate().'%' : '—' }}</h3>
                        <p>Attendance</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $exam && $exam->hasResults() ? number_format($exam->avg_gpa, 2) : '—' }}</h3>
                        <p>Avg GPA {{ optional($exam)->exam_type_title }}</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $exam && $exam->exams_pass_rate !== null ? number_format($exam->exams_pass_rate, 1).'%' : '—' }}</h3>
                        <p>Pass rate</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3>{{ $promo && $promo->hasData() ? number_format($promo->promotion_rate, 1).'%' : '—' }}</h3>
                        <p>Promotion rate</p>
                    </div>
                </div>
            </div>

            @if($exam && $exam->hasResults())
                <div class="white-box mb-20">
                    <h4 class="mb-10">Exam snapshot — {{ $exam->exam_type_title }} ({{ $exam->academic_year }} {{ $exam->academic_title }})</h4>
                    <p class="mb-0">
                        Examined {{ $exam->students_examined }}
                        · completeness {{ $exam->result_completeness !== null ? $exam->result_completeness.'%' : '—' }}
                        · avg marks {{ $exam->avg_marks_percent !== null ? number_format($exam->avg_marks_percent, 1).'%' : '—' }}
                        · fail rate {{ $exam->exams_fail_rate !== null ? number_format($exam->exams_fail_rate, 1).'%' : '—' }}
                        · distinction {{ $exam->distinction_rate !== null ? number_format($exam->distinction_rate, 1).'%' : '—' }}
                    </p>
                </div>
            @else
                <div class="alert alert-info">No exam data for this school in the selected year/term. Rank is excluded; the comparison table shows —.</div>
            @endif

            <div class="row">
                <div class="col-lg-6 mb-20">
                    <div class="white-box">
                        <h4 class="mb-20">Last 30 days</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Students</th>
                                        <th>Attendance</th>
                                        <th>Fees</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($trend as $row)
                                        <tr>
                                            <td>{{ optional($row->metric_date)->toDateString() ?? $row->metric_date }}</td>
                                            <td>{{ $row->students_active }}</td>
                                            <td>{{ $row->attendanceRate() !== null ? $row->attendanceRate().'%' : '—' }}</td>
                                            <td>{{ number_format($row->fees_collected, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4">No daily snapshots yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-20">
                    <div class="white-box">
                        <h4 class="mb-20">Promotion by class</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Class</th>
                                        <th>Promoted</th>
                                        <th>Failed / repeat</th>
                                        <th>Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $byClass = optional($promo)->by_class ?? []; @endphp
                                    @forelse($byClass as $row)
                                        <tr>
                                            <td>{{ $row['class_name'] ?? '—' }}</td>
                                            <td>{{ $row['promoted'] ?? 0 }}</td>
                                            <td>{{ $row['failed'] ?? 0 }}</td>
                                            <td>{{ isset($row['rate']) && $row['rate'] !== null ? $row['rate'].'%' : '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4">No promotion records for this academic year.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="white-box mb-20">
                <h4 class="mb-20">Top 5 students per class</h4>
                @forelse($topByClass as $className => $rows)
                    <h5 class="mt-20">{{ $className }}</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Student</th>
                                    <th>Admission no</th>
                                    <th>Section</th>
                                    <th>GPA</th>
                                    <th>Total marks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    <tr>
                                        <td>{{ $row->position }}</td>
                                        <td>{{ $row->student_name }}</td>
                                        <td>{{ $row->admission_no ?: '—' }}</td>
                                        <td>{{ $row->section_name ?: '—' }}</td>
                                        <td>{{ number_format($row->gpa, 2) }}</td>
                                        <td>{{ number_format($row->total_mark, 1) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @empty
                    <p class="mb-0">No top-performer snapshot for this exam term.</p>
                @endforelse
            </div>

            <div class="white-box">
                <h4 class="mb-20">Exam terms on file</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Year</th>
                                <th>Term</th>
                                <th>Examined</th>
                                <th>Avg GPA</th>
                                <th>Avg %</th>
                                <th>Pass rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($examHistory as $row)
                                <tr>
                                    <td>{{ $row->academic_year }} {{ $row->academic_title }}</td>
                                    <td>{{ $row->exam_type_title }}</td>
                                    <td>{{ $row->students_examined }}</td>
                                    <td>{{ $row->avg_gpa !== null ? number_format($row->avg_gpa, 2) : '—' }}</td>
                                    <td>{{ $row->avg_marks_percent !== null ? number_format($row->avg_marks_percent, 1).'%' : '—' }}</td>
                                    <td>{{ $row->exams_pass_rate !== null ? number_format($row->exams_pass_rate, 1).'%' : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">None yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection
@section('script')
    <script>
        $(function () {
            if (window.location.hash === '#delete-school') {
                $('#cityDeleteSchoolModal').modal('show');
            }
        });
    </script>
@endsection
