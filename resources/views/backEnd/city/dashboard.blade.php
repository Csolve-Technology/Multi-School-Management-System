@extends('backEnd.master')
@section('title')
    City Education Office
@endsection
@section('mainContent')
    @php
        $levelOf = function ($name) {
            $n = strtolower((string) $name);
            if (str_contains($n, 'preprimary') || str_contains($n, 'pre-primary') || str_contains($n, 'pre primary')) {
                return 'preprimary';
            }
            if (str_contains($n, 'secondary')) {
                return 'secondary';
            }
            if (str_contains($n, 'primary')) {
                return 'primary';
            }
            return 'other';
        };
        $levelMeta = [
            'secondary' => 'Secondary',
            'primary' => 'Primary',
            'preprimary' => 'Pre-primary',
            'other' => 'Other',
        ];
        $levelCounts = array_fill_keys(array_keys($levelMeta), 0);
        $levelStudents = array_fill_keys(array_keys($levelMeta), 0);
        foreach ($metrics as $metricRow) {
            $lvl = $levelOf(optional($metricRow->school)->school_name);
            $levelCounts[$lvl]++;
            $levelStudents[$lvl] += (int) $metricRow->students_active;
        }
        $chartMetrics = $metrics->filter(function ($m) {
            return (int) $m->students_active > 0;
        })->sortByDesc('students_active')->values();
        $maxStudents = max(1, (int) $chartMetrics->max('students_active'));
        $attendanceCharts = $metrics->filter(function ($m) {
            return (int) $m->attendance_total > 0;
        })->sortByDesc(function ($m) {
            return $m->attendanceRate();
        })->values();
        $genderTotal = (int) $totals['students_male'] + (int) $totals['students_female'];
        $maleShare = $genderTotal ? round(($totals['students_male'] / $genderTotal) * 100, 1) : 0;
        $femaleShare = $genderTotal ? round(($totals['students_female'] / $genderTotal) * 100, 1) : 0;
        $activeDays = $trend->filter(function ($row) {
            return (int) $row->attendance_total > 0 || (float) $row->fees_collected > 0;
        });
        $scopeBits = [];
        if ($schoolId) {
            $picked = $schoolOptions->firstWhere('id', (int) $schoolId);
            $scopeBits[] = $picked ? $picked->school_name : 'Selected school';
        } else {
            $scopeBits[] = 'All schools';
        }
        if ($level && isset($levelOptions[$level])) {
            $scopeBits[] = $levelOptions[$level];
        }
        $scopeBits[] = $academicYear !== '' ? 'Year '.$academicYear : 'Current academic year';
        if ($className !== '') {
            $scopeBits[] = $className;
        }
        if ($gender === 'male') {
            $scopeBits[] = 'Male students';
        } elseif ($gender === 'female') {
            $scopeBits[] = 'Female students';
        }
        $scopeBits[] = 'Attendance '. \Carbon\Carbon::parse($date)->format('d M Y');
    @endphp
    <style>
        .ceo-dash {
            --ink: #142033;
            --muted: #5d6b7c;
            --line: #e3e8ee;
            --navy: #12304f;
            --navy-2: #1b4f72;
            --teal: #0f6e6b;
            --gold: #8a5a12;
            --paper: #ffffff;
            --canvas: #f3f5f8;
            --warn: #9a3412;
            --ok: #166534;
            color: var(--ink);
            font-size: 14px;
            line-height: 1.45;
            margin: -8px 0 24px;
        }
        .ceo-dash * { box-sizing: border-box; }
        .ceo-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            margin-bottom: 16px;
        }
        .ceo-kicker {
            margin: 0 0 4px;
            font-size: 11px;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--teal);
            font-weight: 700;
        }
        .ceo-head h1 {
            margin: 0;
            font-size: 28px;
            line-height: 1.15;
            font-weight: 700;
            color: var(--navy);
        }
        .ceo-scope {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 13px;
        }
        .ceo-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .ceo-actions a {
            display: inline-flex;
            align-items: center;
            height: 36px;
            padding: 0 14px;
            border-radius: 8px;
            border: 1px solid #c9d3df;
            background: #fff;
            color: var(--navy);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }
        .ceo-actions a:hover { background: #f7f9fb; color: var(--navy); }
        .ceo-actions a.is-primary { background: var(--navy); border-color: var(--navy); color: #fff; }
        .ceo-panel {
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 18px 18px 8px;
            margin-bottom: 16px;
            box-shadow: 0 1px 2px rgba(20, 32, 51, .04);
        }
        .ceo-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
        }
        .ceo-panel h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
        }
        .ceo-panel .ceo-sub {
            margin: 3px 0 0;
            color: var(--muted);
            font-size: 12.5px;
        }
        .ceo-filters {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px 14px;
            margin-bottom: 12px;
        }
        .ceo-field label {
            display: block;
            margin-bottom: 6px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .ceo-field select,
        .ceo-field input[type="date"] {
            width: 100%;
            height: 40px;
            border: 1px solid #d5dee8;
            border-radius: 8px;
            background: #fff;
            color: var(--ink);
            padding: 0 10px;
            font-size: 14px;
        }
        .ceo-field select:focus,
        .ceo-field input:focus {
            outline: 2px solid rgba(18, 48, 79, .18);
            border-color: var(--navy-2);
        }
        .ceo-filter-actions {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }
        .ceo-filter-actions button,
        .ceo-filter-actions a {
            height: 40px;
            border-radius: 8px;
            padding: 0 16px;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid var(--navy);
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .ceo-filter-actions button { background: var(--navy); color: #fff; }
        .ceo-filter-actions a { background: #fff; color: var(--navy); }
        .ceo-note { margin: 0 0 10px; color: var(--muted); font-size: 12.5px; }
        .ceo-kpis,
        .ceo-insights,
        .ceo-grid-2,
        .ceo-grid-side,
        .ceo-ranks,
        .ceo-filters {
            min-width: 0;
        }
        .ceo-kpis > *,
        .ceo-insights > *,
        .ceo-grid-2 > *,
        .ceo-grid-side > *,
        .ceo-ranks > *,
        .ceo-panel,
        .ceo-table-wrap {
            min-width: 0;
            max-width: 100%;
        }
        .ceo-kpis {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        .ceo-kpi {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 14px 14px 12px;
            min-height: 108px;
            box-shadow: 0 1px 2px rgba(20, 32, 51, .04);
            border-top: 3px solid var(--navy);
        }
        .ceo-kpi.teal { border-top-color: var(--teal); }
        .ceo-kpi.gold { border-top-color: var(--gold); }
        .ceo-kpi-label {
            display: block;
            font-size: 11px;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
            font-weight: 700;
        }
        .ceo-kpi-value {
            display: block;
            margin-top: 8px;
            font-size: 26px;
            line-height: 1.1;
            font-weight: 700;
            color: var(--navy);
            letter-spacing: -.02em;
        }
        .ceo-kpi-note { display: block; margin-top: 6px; color: var(--muted); font-size: 12px; }
        .ceo-insights {
            display: grid;
            grid-template-columns: 1.3fr repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 16px;
        }
        .ceo-level, .ceo-lead {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 14px;
        }
        .ceo-level h2, .ceo-lead span {
            margin: 0;
            font-size: 11px;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: var(--muted);
            font-weight: 700;
        }
        .ceo-level-row { display: flex; align-items: center; gap: 8px; margin-top: 10px; }
        .ceo-level-row b { width: 92px; font-size: 13px; font-weight: 600; }
        .ceo-track { flex: 1; height: 8px; background: #eef2f6; border-radius: 99px; overflow: hidden; }
        .ceo-track i { display: block; height: 100%; background: var(--navy); border-radius: 99px; }
        .ceo-track.teal i { background: var(--teal); }
        .ceo-level-row em { width: 72px; text-align: right; font-style: normal; font-size: 12px; color: var(--muted); }
        .ceo-lead strong {
            display: block;
            margin-top: 8px;
            font-size: 16px;
            line-height: 1.25;
            color: var(--navy);
        }
        .ceo-lead small { color: var(--muted); }
        .ceo-grid-2 { display: grid; grid-template-columns: 1.15fr .85fr; gap: 12px; margin-bottom: 16px; }
        .ceo-grid-side { display: grid; grid-template-columns: .8fr 1.2fr; gap: 12px; margin-bottom: 16px; }
        .ceo-bars { display: flex; flex-direction: column; gap: 10px; }
        .ceo-bar { display: grid; grid-template-columns: minmax(120px, 34%) 1fr 64px; gap: 8px; align-items: center; }
        .ceo-bar span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; }
        .ceo-bar .val { text-align: right; font-variant-numeric: tabular-nums; font-weight: 600; font-size: 13px; }
        .ceo-split { display: flex; height: 14px; border-radius: 99px; overflow: hidden; background: #eef2f6; margin: 12px 0; }
        .ceo-split i { display: block; height: 100%; }
        .ceo-split .m { background: var(--navy); }
        .ceo-split .f { background: #3d8b8a; }
        .ceo-legend { display: flex; gap: 16px; font-size: 13px; color: var(--muted); }
        .ceo-legend b { color: var(--ink); }
        .ceo-trend {
            display: flex;
            align-items: flex-end;
            gap: 3px;
            height: 148px;
            padding-top: 8px;
        }
        .ceo-trend-col { flex: 1; height: 100%; display: flex; align-items: flex-end; }
        .ceo-trend-bar {
            width: 100%;
            background: #d5dee8;
            border-radius: 3px 3px 0 0;
            min-height: 3px;
        }
        .ceo-trend-bar.has { background: var(--navy); }
        .ceo-trend-scale { display: flex; justify-content: space-between; margin-top: 8px; color: var(--muted); font-size: 12px; }
        .ceo-table-wrap { overflow: auto; margin: 0 -6px 10px; }
        .ceo-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 1100px; }
        .ceo-table th {
            position: sticky;
            top: 0;
            text-align: left;
            font-size: 11px;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--muted);
            font-weight: 700;
            background: #f7f9fb;
            border-bottom: 1px solid var(--line);
            padding: 10px 8px;
            white-space: nowrap;
        }
        .ceo-table td {
            padding: 11px 8px;
            border-bottom: 1px solid #eef2f6;
            vertical-align: top;
            color: var(--ink);
        }
        .ceo-table tbody tr:hover td { background: #f8fafc; }
        .ceo-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .ceo-table a { color: var(--navy-2); font-weight: 700; text-decoration: none; }
        .ceo-table a:hover { text-decoration: underline; }
        .ceo-school small { display: block; color: var(--muted); font-weight: 500; }
        .ceo-row-alert td:first-child { box-shadow: inset 3px 0 0 #c2410c; }
        .ceo-chip {
            display: inline-block;
            margin: 0 4px 4px 0;
            padding: 2px 7px;
            border-radius: 99px;
            background: #eef2f6;
            color: #3e4c5e;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .ceo-chip.warn { background: #ffedd5; color: var(--warn); }
        .ceo-chip.ok { background: #dcfce7; color: var(--ok); }
        .ceo-ranks { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .ceo-rank-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .ceo-rank-cols h3 { margin: 0 0 8px; font-size: 12px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); }
        .ceo-rank-cols ol { margin: 0; padding-left: 18px; }
        .ceo-rank-cols li { margin-bottom: 6px; font-size: 13px; }
        .ceo-empty { margin: 0 0 12px; color: var(--muted); }
        .ceo-dash .primary-btn.small {
            background: var(--navy) !important;
            background-image: none !important;
            border: 0 !important;
            border-radius: 7px !important;
            min-height: 30px !important;
            height: 30px !important;
            line-height: 30px !important;
            padding: 0 10px !important;
            font-size: 12px !important;
            box-shadow: none !important;
        }
        @media (max-width: 1200px) {
            .ceo-kpis, .ceo-insights, .ceo-grid-2, .ceo-grid-side, .ceo-ranks { grid-template-columns: 1fr 1fr; }
            .ceo-filters { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 720px) {
            .ceo-head, .ceo-kpis, .ceo-insights, .ceo-grid-2, .ceo-grid-side, .ceo-ranks, .ceo-filters, .ceo-rank-cols { display: grid; grid-template-columns: 1fr; }
            .ceo-head h1 { font-size: 22px; }
            .ceo-bar { grid-template-columns: 1fr; }
        }
    </style>

    <div class="ceo-dash">
        <header class="ceo-head">
            <div>
                <p class="ceo-kicker">City Education Office</p>
                <h1>Education dashboard</h1>
                <p class="ceo-scope">{{ implode(' · ', $scopeBits) }}</p>
                </div>
            <nav class="ceo-actions">
                <a class="is-primary" href="{{ route('city.schools') }}">Schools</a>
                <a href="{{ route('city.export', $filterQuery) }}">Export CSV</a>
                <a href="{{ route('city.audit') }}">Audit log</a>
            </nav>
        </header>

        <section class="ceo-panel">
            <div class="ceo-panel-head">
                <div>
                    <h2>Filters</h2>
                    <p class="ceo-sub">Every card, chart, and table below follows this selection.</p>
                </div>
            </div>
            <form method="GET" action="{{ route('city.dashboard') }}">
                <div class="ceo-filters">
                    <div class="ceo-field">
                        <label for="ceo-school">School</label>
                        <select id="ceo-school" name="school_id">
                            <option value="">All schools</option>
                            @foreach($schoolOptions as $schoolOption)
                                <option value="{{ $schoolOption->id }}" {{ (int)$schoolId === (int)$schoolOption->id ? 'selected' : '' }}>{{ $schoolOption->school_name }}</option>
                            @endforeach
                        </select>
        </div>
                    <div class="ceo-field">
                        <label for="ceo-level">Level</label>
                        <select id="ceo-level" name="level">
                            <option value="">All levels</option>
                            @foreach($levelOptions as $levelKey => $levelLabel)
                                <option value="{{ $levelKey }}" {{ (string)$level === (string)$levelKey ? 'selected' : '' }}>{{ $levelLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ceo-field">
                        <label for="ceo-year">Academic year</label>
                        <select id="ceo-year" name="academic_year">
                                <option value="">Each school’s current year</option>
                                @foreach($academicYearOptions as $year)
                                    <option value="{{ $year }}" {{ (string)$academicYear === (string)$year ? 'selected' : '' }}>{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                    <div class="ceo-field">
                        <label for="ceo-class">Class</label>
                        <select id="ceo-class" name="class_name">
                            <option value="">All classes</option>
                            @foreach($classOptions as $classOption)
                                <option value="{{ $classOption }}" {{ (string)$className === (string)$classOption ? 'selected' : '' }}>{{ $classOption }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ceo-field">
                        <label for="ceo-gender">Gender</label>
                        <select id="ceo-gender" name="gender">
                            <option value="">All students</option>
                            <option value="male" {{ $gender === 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ $gender === 'female' ? 'selected' : '' }}>Female</option>
                        </select>
                    </div>
                    <div class="ceo-field">
                        <label for="ceo-term">Exam term</label>
                        <select id="ceo-term" name="exam_term">
                                <option value="">Latest term with results</option>
                                @foreach($examTermOptions as $term)
                                    <option value="{{ $term }}" {{ (string)$examTerm === (string)$term ? 'selected' : '' }}>{{ $term }}</option>
                                @endforeach
                            </select>
                        </div>
                    <div class="ceo-field">
                        <label for="ceo-date">Attendance date</label>
                        <input id="ceo-date" type="date" name="date" value="{{ $date }}">
                    </div>
                    <div class="ceo-filter-actions">
                        <button type="submit">Apply</button>
                        <a href="{{ route('city.dashboard') }}">Reset</a>
                    </div>
                </div>
            </form>
            <p class="ceo-note">Figures come from current school records. A class filter limits teachers to staff assigned to that class.</p>
        </section>

        <section class="ceo-kpis" aria-label="Key figures">
            <article class="ceo-kpi">
                <span class="ceo-kpi-label">Schools</span>
                <strong class="ceo-kpi-value">{{ number_format($totals['schools']) }}</strong>
                <span class="ceo-kpi-note">In this selection</span>
            </article>
            <article class="ceo-kpi teal">
                <span class="ceo-kpi-label">Active students</span>
                <strong class="ceo-kpi-value">{{ number_format($totals['students_active']) }}</strong>
                <span class="ceo-kpi-note">{{ number_format($totals['students_total']) }} on roll · {{ number_format($totals['parents_total']) }} parents</span>
            </article>
            <article class="ceo-kpi">
                <span class="ceo-kpi-label">Teachers</span>
                <strong class="ceo-kpi-value">{{ number_format($totals['teachers_total']) }}</strong>
                <span class="ceo-kpi-note">{{ $totals['student_teacher_ratio'] !== null ? $totals['student_teacher_ratio'].' students per teacher' : 'No teacher records' }}</span>
            </article>
            <article class="ceo-kpi">
                <span class="ceo-kpi-label">Other staff</span>
                <strong class="ceo-kpi-value">{{ number_format($totals['staff_total']) }}</strong>
                <span class="ceo-kpi-note">{{ number_format($totals['classes_total']) }} classes · {{ number_format($totals['sections_total']) }} sections</span>
            </article>
            <article class="ceo-kpi teal">
                <span class="ceo-kpi-label">Attendance today</span>
                <strong class="ceo-kpi-value">{{ $totals['attendance_rate'] !== null ? $totals['attendance_rate'].'%' : '—' }}</strong>
                <span class="ceo-kpi-note">{{ number_format($totals['attendance_present']) }} present of {{ number_format($totals['attendance_total']) }} marked</span>
            </article>
            <article class="ceo-kpi teal">
                <span class="ceo-kpi-label">Attendance, 7 days</span>
                <strong class="ceo-kpi-value">{{ $totals['attendance_7d_rate'] !== null ? $totals['attendance_7d_rate'].'%' : '—' }}</strong>
                <span class="ceo-kpi-note">Ending {{ \Carbon\Carbon::parse($date)->format('d M Y') }}</span>
            </article>
            <article class="ceo-kpi gold">
                <span class="ceo-kpi-label">Average GPA</span>
                <strong class="ceo-kpi-value">{{ $totals['avg_gpa'] !== null ? number_format($totals['avg_gpa'], 2) : '—' }}</strong>
                <span class="ceo-kpi-note">{{ $totals['students_examined'] ? number_format($totals['students_examined']).' students examined' : 'No results for this year' }}</span>
            </article>
            <article class="ceo-kpi gold">
                <span class="ceo-kpi-label">Average marks</span>
                <strong class="ceo-kpi-value">{{ $totals['avg_marks_percent'] !== null ? number_format($totals['avg_marks_percent'], 1).'%' : '—' }}</strong>
                <span class="ceo-kpi-note">{{ $examTerm !== '' ? $examTerm : 'Latest term with results' }}</span>
            </article>
            <article class="ceo-kpi gold">
                <span class="ceo-kpi-label">Pass rate</span>
                <strong class="ceo-kpi-value">{{ $totals['exams_pass_rate'] !== null ? number_format($totals['exams_pass_rate'], 1).'%' : '—' }}</strong>
                <span class="ceo-kpi-note">Weighted by students examined</span>
            </article>
            <article class="ceo-kpi gold">
                <span class="ceo-kpi-label">Promotion rate</span>
                <strong class="ceo-kpi-value">{{ $totals['promotion_rate'] !== null ? number_format($totals['promotion_rate'], 1).'%' : '—' }}</strong>
                <span class="ceo-kpi-note">{{ $totals['promotion_rate'] === null ? 'No promotion records' : 'For the selected year' }}</span>
            </article>
            <article class="ceo-kpi">
                <span class="ceo-kpi-label">Fees collected</span>
                <strong class="ceo-kpi-value">{{ number_format($totals['fees_collected_mtd'], 0) }}</strong>
                <span class="ceo-kpi-note">Month to {{ \Carbon\Carbon::parse($date)->format('d M') }} · {{ number_format($totals['fees_collected'], 0) }} on the day</span>
            </article>
            <article class="ceo-kpi">
                <span class="ceo-kpi-label">Fees due</span>
                <strong class="ceo-kpi-value">{{ number_format($totals['fees_due'], 0) }}</strong>
                <span class="ceo-kpi-note">Assigned minus payments and discounts</span>
            </article>
        </section>

        <section class="ceo-insights">
            <div class="ceo-level">
                <h2>Enrolment by level</h2>
                @foreach($levelMeta as $key => $label)
                    @if($levelCounts[$key] > 0)
                        @php
                            $bar = $totals['students_active']
                                ? round(($levelStudents[$key] / $totals['students_active']) * 100, 1)
                                : round(($levelCounts[$key] / max(1, $totals['schools'])) * 100, 1);
                        @endphp
                        <div class="ceo-level-row">
                            <b>{{ $label }}</b>
                            <div class="ceo-track {{ $key === 'primary' ? 'teal' : '' }}"><i style="width: {{ max($bar, $levelCounts[$key] ? 4 : 0) }}%"></i></div>
                            <em>{{ number_format($levelStudents[$key]) }} · {{ $levelCounts[$key] }}</em>
                    </div>
                    @endif
                @endforeach
                </div>
            <article class="ceo-lead">
                <span>Highest result</span>
                <strong>{{ $glance['result']['school'] ?? '—' }}</strong>
                <small>{{ isset($glance['result']['value']) ? number_format($glance['result']['value'], 2).' GPA' : 'No exam results in this selection' }}</small>
            </article>
            <article class="ceo-lead">
                <span>Highest promotion</span>
                <strong>{{ $glance['promotion']['school'] ?? '—' }}</strong>
                <small>{{ isset($glance['promotion']['value']) ? number_format($glance['promotion']['value'], 1).'%' : 'No promotion records' }}</small>
            </article>
            <article class="ceo-lead">
                <span>Highest attendance</span>
                <strong>{{ $glance['attendance']['school'] ?? '—' }}</strong>
                <small>{{ isset($glance['attendance']['value']) ? $glance['attendance']['value'].'% on the selected day' : 'No attendance marked' }}</small>
            </article>
            <article class="ceo-lead">
                <span>Largest enrolment</span>
                <strong>{{ $glance['size']['school'] ?? '—' }}</strong>
                <small>{{ isset($glance['size']['value']) ? number_format($glance['size']['value']).' active students' : 'No students' }}</small>
            </article>
        </section>

        <div class="ceo-grid-2">
            <section class="ceo-panel">
                <div class="ceo-panel-head">
                    <div>
                        <h2>Enrolment by school</h2>
                        <p class="ceo-sub">Schools with no students in this filter remain in the comparison table.</p>
                    </div>
                </div>
                <div class="ceo-bars">
                    @forelse($chartMetrics as $m)
                        <div class="ceo-bar">
                            <span title="{{ optional($m->school)->school_name }}">{{ optional($m->school)->school_name }}</span>
                            <div class="ceo-track"><i style="width: {{ round(($m->students_active / $maxStudents) * 100, 1) }}%"></i></div>
                            <span class="val">{{ number_format($m->students_active) }}</span>
                    </div>
                    @empty
                        <p class="ceo-empty">No active students match these filters.</p>
                    @endforelse
                </div>
            </section>
            <section class="ceo-panel">
                <div class="ceo-panel-head">
                    <div>
                        <h2>Attendance on {{ \Carbon\Carbon::parse($date)->format('d M Y') }}</h2>
                        <p class="ceo-sub">Share of marked students recorded present.</p>
                    </div>
                </div>
                <div class="ceo-bars">
                    @forelse($attendanceCharts as $m)
                        <div class="ceo-bar">
                            <span title="{{ optional($m->school)->school_name }}">{{ optional($m->school)->school_name }}</span>
                            <div class="ceo-track teal"><i style="width: {{ $m->attendanceRate() }}%"></i></div>
                            <span class="val">{{ $m->attendanceRate() }}%</span>
                    </div>
                    @empty
                        <p class="ceo-empty">No attendance was recorded for the selected students on this date.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="ceo-grid-side">
            <section class="ceo-panel">
                <div class="ceo-panel-head">
                    <div>
                        <h2>Students by gender</h2>
                        <p class="ceo-sub">Active students with a recorded gender.</p>
                    </div>
                </div>
                @if($genderTotal)
                    <div class="ceo-split" aria-hidden="true">
                        <i class="m" style="width: {{ $maleShare }}%"></i>
                        <i class="f" style="width: {{ $femaleShare }}%"></i>
                    </div>
                    <div class="ceo-legend">
                        <span>Male <b>{{ number_format($totals['students_male']) }}</b> ({{ $maleShare }}%)</span>
                        <span>Female <b>{{ number_format($totals['students_female']) }}</b> ({{ $femaleShare }}%)</span>
                    </div>
                    @if($totals['students_active'] > $genderTotal)
                        <p class="ceo-note" style="margin-top:10px;">{{ number_format($totals['students_active'] - $genderTotal) }} active students have no gender recorded.</p>
                    @endif
                @else
                    <p class="ceo-empty">No active students for these filters.</p>
                @endif
            </section>
            <section class="ceo-panel">
                <div class="ceo-panel-head">
                    <div>
                        <h2>Attendance trend</h2>
                        <p class="ceo-sub">Daily attendance rate for the 30 days ending {{ \Carbon\Carbon::parse($date)->format('d M Y') }}. Grey marks a day with no register.</p>
                    </div>
                </div>
                <div class="ceo-trend">
                    @foreach($trend as $row)
                        @php $rate = $row->attendanceRate(); @endphp
                        <div class="ceo-trend-col" title="{{ \Carbon\Carbon::parse($row->metric_date)->format('d M Y') }}: {{ $rate !== null ? $rate.'%' : 'No register' }}">
                            <div class="ceo-trend-bar {{ $rate !== null ? 'has' : '' }}" style="height: {{ $rate !== null ? max(8, $rate) : 4 }}%"></div>
                    </div>
                    @endforeach
                </div>
                <div class="ceo-trend-scale">
                    <span>{{ \Carbon\Carbon::parse($trend->first()->metric_date ?? $date)->format('d M') }}</span>
                    <span>{{ \Carbon\Carbon::parse($date)->format('d M Y') }}</span>
                </div>
            </section>
            </div>

        <section class="ceo-panel">
            <div class="ceo-panel-head">
                <div>
                    <h2>School comparison</h2>
                    <p class="ceo-sub">Rows with an orange mark have attendance under 80%, a pass rate under 50%, or promotion under 70%.</p>
                </div>
            </div>
            <div class="ceo-table-wrap">
                <table class="ceo-table">
                                <thead>
                                    <tr>
                                        <th>School</th>
                            <th class="num">Students</th>
                            <th class="num">Teachers</th>
                            <th class="num">Staff</th>
                            <th class="num">Ratio</th>
                            <th class="num">Attendance</th>
                            <th class="num">Result</th>
                            <th class="num">Pass</th>
                            <th class="num">Rank</th>
                            <th class="num">Promotion</th>
                            <th class="num">Rank</th>
                            <th class="num">Fees MTD</th>
                            <th>Attention</th>
                            <th>Access</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($metrics as $m)
                                        @php
                                            $exam = $examBySchool->get($m->school_id);
                                            $promo = $promoBySchool->get($m->school_id);
                                            $hasExam = $exam && $exam->hasResults();
                                            $hasPromo = $promo && $promo->hasData();
                                $alerts = [];
                                $notes = [];
                                if ($m->attendanceBelowThreshold()) { $alerts[] = 'Attendance under 80%'; }
                                if (!$hasExam) { $notes[] = 'No exam results'; }
                                elseif ($exam->exams_pass_rate !== null && $exam->exams_pass_rate < 50) { $alerts[] = 'Pass rate under 50%'; }
                                if ($hasPromo && $promo->promotion_rate < 70) { $alerts[] = 'Promotion under 70%'; }
                                        @endphp
                            <tr class="{{ $alerts ? 'ceo-row-alert' : '' }}">
                                <td class="ceo-school">
                                    <a href="{{ route('city.schools.show', array_merge(['schoolId' => $m->school_id], array_diff_key($filterQuery, array_flip(['school_id', 'level'])))) }}">
                                                    {{ optional($m->school)->school_name }}
                                                </a>
                                    <small>{{ $levelMeta[$levelOf(optional($m->school)->school_name)] ?? '' }}</small>
                                            </td>
                                <td class="num">{{ number_format($m->students_active) }}<br><small style="color:#5d6b7c">of {{ number_format($m->students_total) }}</small></td>
                                <td class="num">{{ number_format($m->teachers_total) }}</td>
                                <td class="num">{{ number_format($m->staff_total) }}</td>
                                <td class="num">{{ $m->studentTeacherRatio() !== null ? $m->studentTeacherRatio().':1' : '—' }}</td>
                                <td class="num">
                                                @if($m->attendance_total)
                                                    {{ $m->attendanceRate() }}%
                                                    @if($m->attendance_7d_total)
                                            <br><small style="color:#5d6b7c">7-day {{ $m->attendance7dRate() }}%</small>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                <td class="num">
                                                @if($hasExam)
                                        {{ number_format($exam->avg_gpa, 2) }}
                                                    @if($exam->avg_marks_percent !== null)
                                            <br><small style="color:#5d6b7c">{{ number_format($exam->avg_marks_percent, 1) }}%</small>
                                                    @endif
                                                @else
                                                    —
                                                @endif
                                            </td>
                                <td class="num">{{ $hasExam && $exam->exams_pass_rate !== null ? number_format($exam->exams_pass_rate, 1).'%' : '—' }}</td>
                                <td class="num">{{ $ranks['result'][$m->school_id] ?? '—' }}</td>
                                <td class="num">{{ $hasPromo && $promo->promotion_rate !== null ? number_format($promo->promotion_rate, 1).'%' : '—' }}</td>
                                <td class="num">{{ $ranks['promotion'][$m->school_id] ?? '—' }}</td>
                                <td class="num">
                                    {{ number_format($feesMtdBySchool[$m->school_id] ?? 0, 0) }}
                                    <br><small style="color:#5d6b7c">due {{ number_format($m->fees_due, 0) }}</small>
                                            </td>
                                            <td>
                                    @foreach($alerts as $flag)
                                        <span class="ceo-chip warn">{{ $flag }}</span>
                                    @endforeach
                                    @foreach($notes as $flag)
                                        <span class="ceo-chip">{{ $flag }}</span>
                                    @endforeach
                                    @if(!$alerts && !$notes)
                                        <span class="ceo-chip ok">No alerts</span>
                                    @endif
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
                                <td colspan="14">No schools match these filters.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
            </div>
        </section>

        <section class="ceo-ranks" aria-label="School rankings">
            @foreach(['result' => 'Results', 'promotion' => 'Promotion', 'attendance' => 'Attendance', 'students' => 'Enrolment', 'teachers' => 'Teachers'] as $key => $label)
                <article class="ceo-panel" style="margin-bottom:0;">
                    <div class="ceo-panel-head">
                        <div>
                            <h2>{{ $label }}</h2>
                            <p class="ceo-sub">Highest and lowest in this selection.</p>
                        </div>
                    </div>
                    <div class="ceo-rank-cols">
                        <div>
                            <h3>Highest</h3>
                            <ol>
                                @forelse($rankBoards[$key]['top'] as $row)
                                    <li>{{ $row['school'] }} — {{ $row['value'] }}</li>
                                @empty
                                    <li>No data</li>
                                @endforelse
                            </ol>
                        </div>
                        <div>
                            <h3>Lowest</h3>
                            <ol>
                                @forelse($rankBoards[$key]['bottom'] as $row)
                                    <li>{{ $row['school'] }} — {{ $row['value'] }}</li>
                                @empty
                                    <li>No data</li>
                                @endforelse
                            </ol>
                        </div>
                    </div>
                </article>
                @endforeach
        </section>

        <div class="ceo-grid-2">
            <section class="ceo-panel">
                <div class="ceo-panel-head">
                    <div>
                        <h2>Top students</h2>
                        <p class="ceo-sub">Highest GPA in the selected exam term, across the filtered schools.</p>
                    </div>
            </div>
                <div class="ceo-table-wrap">
                    <table class="ceo-table" style="min-width:640px;">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Student</th>
                                        <th>School</th>
                                        <th>Class</th>
                                <th class="num">GPA</th>
                                <th class="num">Marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($cityTop5 as $i => $row)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                    <td>{{ $row->student_name }}<br><small style="color:#5d6b7c">{{ $row->admission_no ?: 'No admission no.' }}</small></td>
                                            <td>{{ optional($row->school)->school_name }}</td>
                                            <td>{{ $row->class_name }}{{ $row->section_name ? ' / '.$row->section_name : '' }}</td>
                                    <td class="num">{{ number_format($row->gpa, 2) }}</td>
                                    <td class="num">{{ number_format($row->total_mark, 1) }}</td>
                                        </tr>
                                    @empty
                                <tr><td colspan="6">No exam results for the selected term.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
            </section>
            <section class="ceo-panel">
                <div class="ceo-panel-head">
                    <div>
                        <h2>Recent registers</h2>
                        <p class="ceo-sub">Days in the last 30 with attendance or fee payments. Enrolment above is the current roll, not a daily history.</p>
                    </div>
                </div>
                <div class="ceo-table-wrap">
                    <table class="ceo-table" style="min-width:520px;">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                <th class="num">Present</th>
                                <th class="num">Marked</th>
                                <th class="num">Rate</th>
                                <th class="num">Fees</th>
                                    </tr>
                                </thead>
                                <tbody>
                            @forelse($activeDays->reverse() as $row)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($row->metric_date)->format('d M Y') }}</td>
                                    <td class="num">{{ number_format($row->attendance_present) }}</td>
                                    <td class="num">{{ number_format($row->attendance_total) }}</td>
                                    <td class="num">{{ $row->attendanceRate() !== null ? $row->attendanceRate().'%' : '—' }}</td>
                                    <td class="num">{{ number_format($row->fees_collected, 0) }}</td>
                                        </tr>
                                    @empty
                                <tr><td colspan="5">No attendance or fee records in the last 30 days.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                </div>
            </section>
        </div>
    </div>
@endsection
