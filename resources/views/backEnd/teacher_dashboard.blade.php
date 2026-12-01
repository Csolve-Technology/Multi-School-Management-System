@extends('backEnd.master')
@section('title')
    {{ @Auth::user()->roles->name }} @lang('common.dashboard')
@endsection
@php
    $t = $teacherDashboard ?? [];
    $students = $t['students'] ?? ['total' => 0, 'male' => 0, 'female' => 0];
    $homework = $t['homework'] ?? ['total' => 0, 'upcoming' => 0, 'evaluation_pending' => 0];
    $leaves = $t['leaves'] ?? ['total' => 0, 'pending' => 0, 'approved' => 0];
    $attendance = $t['attendanceToday'] ?? ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0, 'percent' => 0];
    $quickLinks = $t['quickLinks'] ?? [];
    $todayPeriods = $t['todayPeriods'] ?? collect();
    $assignments = $t['assignments'] ?? collect();
    $homerooms = $t['homerooms'] ?? collect();
    $staffName = optional($t['staff'] ?? null)->full_name ?? Auth::user()->full_name;
@endphp
@push('css')
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/css/fullcalendar.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/core/main.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/daygrid/main.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/timegrid/main.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/list/main.css') }}" />
    <style>
        .td-wrap {
            --td-ink: #102a43;
            --td-muted: #627d98;
            --td-line: #d9e2ec;
            --td-bg: #f0f4f8;
            --td-accent: #0967d2;
            --td-teal: #0e7c66;
            --td-amber: #cb6e17;
            --td-rose: #ba174e;
        }
        .td-hero {
            background: linear-gradient(135deg, #102a43 0%, #243b53 45%, #0967d2 130%);
            border-radius: 18px;
            color: #fff;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 16px 40px rgba(16, 42, 67, .18);
        }
        .td-hero h3 { color: #fff; margin: 0 0 6px; font-size: 24px; font-weight: 700; }
        .td-hero p { margin: 0; opacity: .88; font-size: 13px; }
        .td-kpi {
            background: #fff;
            border: 1px solid var(--td-line);
            border-radius: 16px;
            padding: 18px;
            height: 100%;
            box-shadow: 0 10px 28px rgba(16, 42, 67, .05);
            transition: transform .2s ease, box-shadow .2s ease;
            display: block;
            text-decoration: none !important;
            color: inherit;
        }
        .td-kpi:hover { transform: translateY(-3px); box-shadow: 0 16px 34px rgba(16, 42, 67, .1); }
        .td-kpi .eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--td-muted); font-size: 12px; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 8px;
        }
        .td-kpi .eyebrow i { color: var(--td-accent); }
        .td-kpi .value { color: var(--td-ink); font-size: 30px; font-weight: 700; line-height: 1.1; margin-bottom: 8px; }
        .td-kpi .meta { color: var(--td-muted); font-size: 12px; }
        .td-pill {
            display: inline-flex; align-items: center; gap: 6px;
            border-radius: 999px; padding: 4px 10px; font-size: 12px; font-weight: 600;
            background: var(--td-bg); color: var(--td-ink);
        }
        .td-pill.m { background: rgba(9,103,210,.1); color: #0967d2; }
        .td-pill.f { background: rgba(186,23,78,.1); color: #ba174e; }
        .td-panel {
            background: #fff;
            border: 1px solid var(--td-line);
            border-radius: 16px;
            padding: 18px;
            height: 100%;
            box-shadow: 0 10px 28px rgba(16, 42, 67, .05);
        }
        .td-panel h4 { margin: 0 0 4px; font-size: 16px; font-weight: 700; color: var(--td-ink); }
        .td-panel .sub { color: var(--td-muted); font-size: 12px; margin-bottom: 14px; }
        .td-att-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 10px; }
        .td-att-card { border-radius: 12px; padding: 12px; background: var(--td-bg); text-align: center; }
        .td-att-card .n { font-size: 22px; font-weight: 700; color: var(--td-ink); }
        .td-att-card .t { font-size: 11px; color: var(--td-muted); text-transform: uppercase; letter-spacing: .03em; }
        .td-att-card.present .n { color: var(--td-teal); }
        .td-att-card.absent .n { color: var(--td-rose); }
        .td-att-card.rate .n { color: var(--td-accent); }
        .td-progress { height: 8px; border-radius: 999px; background: #e4ebf3; overflow: hidden; margin-top: 14px; }
        .td-progress > span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #0e7c66, #0967d2); }
        .td-table-wrap { max-height: 320px; overflow: auto; border: 1px solid var(--td-line); border-radius: 12px; }
        .td-table { width: 100%; margin: 0; }
        .td-table thead th {
            position: sticky; top: 0; background: #f8fafc; z-index: 1;
            font-size: 11px; text-transform: uppercase; letter-spacing: .04em;
            color: var(--td-muted); border-bottom: 1px solid var(--td-line); padding: 10px 12px;
        }
        .td-table tbody td { padding: 10px 12px; border-bottom: 1px solid #eef2f6; font-size: 13px; color: var(--td-ink); }
        .td-table tbody tr:last-child td { border-bottom: 0; }
        .td-link {
            display: flex; gap: 12px; align-items: flex-start;
            border: 1px solid var(--td-line); border-radius: 14px; padding: 14px;
            background: #fff; height: 100%; text-decoration: none !important; color: inherit;
            transition: border-color .2s ease, transform .2s ease, box-shadow .2s ease;
        }
        .td-link:hover {
            border-color: rgba(9,103,210,.35);
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(16, 42, 67, .08);
        }
        .td-link .ico {
            width: 42px; height: 42px; border-radius: 12px; flex: 0 0 42px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(9,103,210,.1); color: var(--td-accent); font-size: 18px;
        }
        .td-link strong { display: block; color: var(--td-ink); font-size: 14px; margin-bottom: 2px; }
        .td-link span { color: var(--td-muted); font-size: 12px; }
        .td-empty { color: var(--td-muted); font-size: 13px; text-align: center; padding: 18px 8px; }
        .ti-calendar:before { position: absolute; bottom: 17px !important; right: 18px !important; }
        .fc-icon-chevron-left::before { content: ""; }
        .fc-icon-chevron-right::before { content: ""; }
        .fc-button { width: auto; }
        @media (max-width: 767px) {
            .td-att-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .td-kpi .value { font-size: 26px; }
        }
    </style>
@endpush

@section('mainContent')
    <div class="td-wrap">
        <section class="mb-20">
            <div class="container-fluid p-0">
                <div class="td-hero">
                    <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:12px;">
                        <div>
                            <h3>@lang('dashboard.welcome'), {{ $staffName }}</h3>
                            <p>
                                {{ @Auth::user()->roles->name }} ·
                                {{ @Auth::user()->school->school_name }} ·
                                @lang('dashboard.teacher_workspace') ·
                                {{ $t['asOf'] ?? date('Y-m-d') }}
                            </p>
                        </div>
                        <div class="d-flex" style="gap:8px; flex-wrap:wrap;">
                            <span class="td-pill" style="background:rgba(255,255,255,.14);color:#fff;">@lang('dashboard.my_classes'): {{ (int) ($t['classCount'] ?? 0) }}</span>
                            <span class="td-pill" style="background:rgba(255,255,255,.14);color:#fff;">@lang('dashboard.my_subjects'): {{ (int) ($t['subjectCount'] ?? 0) }}</span>
                            <span class="td-pill" style="background:rgba(255,255,255,.14);color:#fff;">@lang('dashboard.today_periods'): {{ (int) ($t['todayPeriodCount'] ?? 0) }}</span>
                        </div>
                    </div>
                </div>

                <div class="row row-gap-24">
                    <div class="col-xl-3 col-md-6">
                        @php $studentsUrl = userPermission('student_list') && Route::has('student_list') ? route('student_list') : null; @endphp
                        <a href="{{ $studentsUrl ?: 'javascript:void(0)' }}" class="td-kpi" @if(!$studentsUrl) style="pointer-events:none;" @endif>
                            <div class="eyebrow"><i class="ti-user"></i> @lang('dashboard.my_students')</div>
                            <div class="value">{{ number_format($students['total']) }}</div>
                            <div class="d-flex" style="gap:8px; flex-wrap:wrap;">
                                <span class="td-pill m">M {{ number_format($students['male']) }}</span>
                                <span class="td-pill f">F {{ number_format($students['female']) }}</span>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        @php
                            $routineUrl = Route::has('view-teacher-routine')
                                ? route('view-teacher-routine')
                                : (Route::has('teacher_class_routine_report') ? route('teacher_class_routine_report') : null);
                        @endphp
                        <a href="{{ $routineUrl ?: 'javascript:void(0)' }}" class="td-kpi" @if(!$routineUrl) style="pointer-events:none;" @endif>
                            <div class="eyebrow"><i class="ti-calendar"></i> @lang('dashboard.today_periods')</div>
                            <div class="value">{{ number_format((int) ($t['todayPeriodCount'] ?? 0)) }}</div>
                            <div class="meta">@lang('dashboard.my_class_routine')</div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        @php $hwUrl = userPermission('homework-list') && Route::has('homework-list') ? route('homework-list') : null; @endphp
                        <a href="{{ $hwUrl ?: 'javascript:void(0)' }}" class="td-kpi" @if(!$hwUrl) style="pointer-events:none;" @endif>
                            <div class="eyebrow"><i class="ti-write"></i> @lang('dashboard.my_homework')</div>
                            <div class="value">{{ number_format($homework['total']) }}</div>
                            <div class="meta">
                                {{ number_format($homework['upcoming']) }} @lang('dashboard.upcoming_submissions') ·
                                {{ number_format($homework['evaluation_pending']) }} @lang('dashboard.pending_evaluation')
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        @php $leaveUrl = userPermission('apply-leave') && Route::has('apply-leave') ? route('apply-leave') : null; @endphp
                        <a href="{{ $leaveUrl ?: 'javascript:void(0)' }}" class="td-kpi" @if(!$leaveUrl) style="pointer-events:none;" @endif>
                            <div class="eyebrow"><i class="ti-shift-right"></i> @lang('dashboard.my_leaves')</div>
                            <div class="value">{{ number_format($leaves['total']) }}</div>
                            <div class="meta">
                                {{ number_format($leaves['pending']) }} @lang('dashboard.pending_leaves') ·
                                {{ number_format($leaves['approved']) }} @lang('dashboard.approved_leaves')
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-20">
            <div class="container-fluid p-0">
                <div class="row row-gap-24">
                    <div class="col-lg-6">
                        <div class="td-panel">
                            <h4>@lang('dashboard.daily_attendance')</h4>
                            <div class="sub">@lang('dashboard.attendance_my_classes') · {{ $t['asOf'] ?? date('Y-m-d') }}</div>
                            <div class="td-att-grid">
                                <div class="td-att-card present">
                                    <div class="n">{{ number_format($attendance['present']) }}</div>
                                    <div class="t">@lang('student.present')</div>
                                </div>
                                <div class="td-att-card absent">
                                    <div class="n">{{ number_format($attendance['absent']) }}</div>
                                    <div class="t">@lang('student.absent')</div>
                                </div>
                                <div class="td-att-card">
                                    <div class="n">{{ number_format($attendance['late']) }}</div>
                                    <div class="t">@lang('student.late')</div>
                                </div>
                                <div class="td-att-card rate">
                                    <div class="n">{{ $attendance['percent'] }}%</div>
                                    <div class="t">@lang('dashboard.attendance_rate')</div>
                                </div>
                            </div>
                            <div class="td-progress"><span style="width: {{ min(100, (float) $attendance['percent']) }}%;"></span></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="td-panel">
                            <h4>@lang('dashboard.today_schedule')</h4>
                            <div class="sub">{{ (int) ($t['todayPeriodCount'] ?? 0) }} @lang('dashboard.today_periods')</div>
                            <div class="td-table-wrap">
                                <table class="td-table">
                                    <thead>
                                        <tr>
                                            <th>@lang('dashboard.time')</th>
                                            <th>@lang('common.class')</th>
                                            <th>@lang('academics.subject')</th>
                                            <th>@lang('dashboard.room')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($todayPeriods as $period)
                                            <tr>
                                                <td>
                                                    {{ $period->start_time ? date('h:i A', strtotime($period->start_time)) : '—' }}
                                                    –
                                                    {{ $period->end_time ? date('h:i A', strtotime($period->end_time)) : '—' }}
                                                </td>
                                                <td>{{ trim(($period->class_name ?? '') . ' ' . ($period->section_name ?? '')) ?: '—' }}</td>
                                                <td>{{ $period->subject_name ?: ($period->period ?? '—') }}</td>
                                                <td>{{ $period->room_no ?? '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="td-empty">@lang('dashboard.no_periods_today')</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-20">
            <div class="container-fluid p-0">
                <div class="row row-gap-24">
                    <div class="col-lg-6">
                        <div class="td-panel">
                            <h4>@lang('dashboard.assigned_subjects')</h4>
                            <div class="sub">{{ (int) ($t['assignmentCount'] ?? 0) }} @lang('common.total')</div>
                            <div class="td-table-wrap">
                                <table class="td-table">
                                    <thead>
                                        <tr>
                                            <th>@lang('common.class')</th>
                                            <th>@lang('common.section')</th>
                                            <th>@lang('academics.subject')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($assignments as $row)
                                            <tr>
                                                <td>{{ $row->class_name ?? '—' }}</td>
                                                <td>{{ $row->section_name ?? '—' }}</td>
                                                <td>{{ $row->subject_name ?? '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="td-empty">@lang('common.no_data_available_in_table')</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="td-panel">
                            <h4>@lang('dashboard.homeroom_classes')</h4>
                            <div class="sub">{{ $homerooms->count() }} @lang('common.total')</div>
                            <div class="td-table-wrap">
                                <table class="td-table">
                                    <thead>
                                        <tr>
                                            <th>@lang('common.class')</th>
                                            <th>@lang('common.section')</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($homerooms as $row)
                                            <tr>
                                                <td>{{ $row->class_name ?? '—' }}</td>
                                                <td>{{ $row->section_name ?? '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="2" class="td-empty">@lang('common.no_data_available_in_table')</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-20">
            <div class="container-fluid p-0">
                <div class="td-panel">
                    <h4>@lang('dashboard.quick_actions')</h4>
                    <div class="sub">@lang('dashboard.teacher_workspace')</div>
                    <div class="row row-gap-24">
                        @forelse($quickLinks as $link)
                            <div class="col-xl-3 col-md-4 col-sm-6">
                                <a href="{{ $link['url'] }}" class="td-link">
                                    <span class="ico"><i class="{{ $link['icon'] }}"></i></span>
                                    <span>
                                        <strong>{{ $link['label'] }}</strong>
                                        <span>{{ $link['desc'] }}</span>
                                    </span>
                                </a>
                            </div>
                        @empty
                            <div class="col-12"><div class="td-empty">@lang('dashboard.no_quick_actions')</div></div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        <div class="row">
            <div class="col-md-6">
                @if (userPermission('notice-board') || userPermission('notice-list'))
                    <section>
                        <div class="container-fluid p-0">
                            <div class="white-box">
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="main-title">
                                            <h3 class="mb-15">@lang('communicate.notice_board')</h3>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <table class="school-table-style w-100">
                                            <thead>
                                                <tr>
                                                    <th>@lang('common.date')</th>
                                                    <th>@lang('dashboard.title')</th>
                                                    <th class="d-flex justify-content-around">@lang('common.actions')</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse(($notices ?? []) as $notice)
                                                    <tr>
                                                        <td>{{ @$notice->publish_on != '' ? dateConvert(@$notice->publish_on) : '' }}</td>
                                                        <td>{{ @$notice->notice_title }}</td>
                                                        <td class="d-flex justify-content-around">
                                                            <a href="{{ route('view-notice', @$notice->id) }}" title="@lang('common.view_notice')"
                                                                class="primary-btn small tr-bg modalLink" data-modal-size="modal-lg">
                                                                <span class="ti-eye"></span>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="3" class="text-center">@lang('common.no_data_available_in_table')</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                @endif
            </div>

            <div class="col-md-6 mt-50-md md_infix_50">
                @if (userPermission('to-do-list'))
                    <section>
                        <div class="container-fluid p-0">
                            <div class="white-box">
                                <div class="row">
                                    <div class="col-lg-6 col-7">
                                        <div class="main-title">
                                            <h3 class="mb-15">@lang('dashboard.to_do_list')</h3>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-5 ml-auto pull-right text-right text-nowrap">
                                        <a href="#" data-toggle="modal" class="primary-btn small fix-gr-bg" data-target="#add_to_do">
                                            <span class="ti-plus pr-2"></span> @lang('common.add')
                                        </a>
                                    </div>
                                    <div class="col-lg-12">
                                        <table class="school-table-style w-100">
                                            <thead>
                                                <tr>
                                                    <th>@lang('dashboard.title')</th>
                                                    <th>@lang('common.date')</th>
                                                    <th>@lang('common.actions')</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse(($toDos ?? []) as $toDoList)
                                                    <tr>
                                                        <td>{{ @$toDoList->todo_title }}</td>
                                                        <td>{{ @$toDoList->date != '' ? dateConvert(@$toDoList->date) : '' }}</td>
                                                        <td>
                                                            <a href="{{ route('view-to-do', @$toDoList->id) }}" class="primary-btn small tr-bg modalLink" data-modal-size="modal-md">
                                                                <span class="ti-eye"></span>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr><td colspan="3" class="text-center">@lang('dashboard.no_do_lists_assigned_yet')</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="modal fade admin-query" id="add_to_do">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h4 class="modal-title">@lang('dashboard.add_to_do')</h4>
                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                </div>
                                <div class="modal-body">
                                    <div class="container-fluid">
                                        {{ Form::open([
                                            'class' => 'form-horizontal',
                                            'files' => true,
                                            'route' => 'saveToDoData',
                                            'method' => 'POST',
                                            'enctype' => 'multipart/form-data',
                                            'onsubmit' => 'return validateToDoForm()',
                                        ]) }}
                                        <div class="row">
                                            <div class="col-lg-12">
                                                <div class="row mt-25">
                                                    <div class="col-lg-12">
                                                        <div class="primary_input">
                                                            <label class="primary_input_label" for="">@lang('dashboard.to_do_title') *</label>
                                                            <input class="primary_input_field form-control" type="text" name="todo_title" id="todo_title">
                                                            <span class="modal_input_validation red_alert"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row mt-30">
                                                    <div class="col-lg-12">
                                                        <div class="primary_input">
                                                            <label class="primary_input_label" for="">@lang('common.date')</label>
                                                            <input class="read-only-input primary_input_field date form-control"
                                                                id="startDate" type="text" autocomplete="off" readonly="true" name="date"
                                                                value="{{ date('m/d/Y') }}"><i class="ti-calendar" id="start-date-icon"></i>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-12 text-center">
                                                    <div class="mt-40 d-flex justify-content-between">
                                                        <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.cancel')</button>
                                                        <input class="primary-btn fix-gr-bg submit" type="submit" value="@lang('common.save')">
                                                    </div>
                                                </div>
                                            </div>
                                            {{ Form::close() }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if (userPermission('calender-section'))
            <section class="mt-20 mb-20">
                <div class="container-fluid p-0">
                    <div class="white-box">
                        <div class="main-title mb-15">
                            <h3>@lang('dashboard.calendar')</h3>
                        </div>
                        <div id="calendar"></div>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection

@push('script')
    @if (userPermission('calender-section'))
        <script src="{{ asset('public/backEnd/assets/vendors/js/fullcalendar.min.js') }}"></script>
        <script src="{{ asset('public/backEnd/assets/vendors/calender_js/core/main.js') }}"></script>
        <script src="{{ asset('public/backEnd/assets/vendors/calender_js/interaction/main.js') }}"></script>
        <script src="{{ asset('public/backEnd/assets/vendors/calender_js/daygrid/main.js') }}"></script>
        <script src="{{ asset('public/backEnd/assets/vendors/calender_js/timegrid/main.js') }}"></script>
        <script src="{{ asset('public/backEnd/assets/vendors/calender_js/list/main.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var calendarEl = document.getElementById('calendar');
                if (!calendarEl || typeof FullCalendar === 'undefined') return;
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    plugins: ['interaction', 'dayGrid', 'timeGrid', 'list'],
                    header: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listWeek' },
                    defaultDate: '{{ date('Y-m-d') }}',
                    navLinks: true,
                    editable: false,
                    events: {!! json_encode($calendar_events ?? []) !!}
                });
                calendar.render();
            });
        </script>
    @endif
    <script>
        function validateToDoForm() {
            var title = document.getElementById('todo_title');
            if (!title || !title.value.trim()) {
                if (title && title.nextElementSibling) {
                    title.nextElementSibling.innerHTML = 'Title is required';
                }
                return false;
            }
            return true;
        }
    </script>
@endpush
