@extends('backEnd.master')
@section('title')
    {{ @Auth::user()->roles->name }} @lang('common.dashboard')
@endsection
@php
    $a = $analytics ?? [
        'students' => ['total' => $totalStudents ?? 0, 'male' => 0, 'female' => 0],
        'teachers' => ['total' => $totalTeachers ?? 0, 'male' => 0, 'female' => 0],
        'staff' => ['total' => $totalStaffs ?? 0, 'male' => 0, 'female' => 0],
        'directors' => ['total' => 0, 'male' => 0, 'female' => 0],
        'viceDirectors' => ['total' => 0, 'male' => 0, 'female' => 0],
        'classCount' => 0,
        'sectionCount' => 0,
        'classes' => collect(),
        'sections' => collect(),
        'attendanceDaily' => ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0, 'percent' => 0],
        'attendanceWeekly' => ['present' => 0, 'absent' => 0, 'late' => 0, 'total' => 0, 'percent' => 0],
        'asOf' => date('Y-m-d'),
    ];
@endphp
@push('css')
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/css/fullcalendar.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/core/main.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/daygrid/main.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/timegrid/main.css') }}" />
    <link rel="stylesheet" href="{{ asset('public/backEnd/assets/vendors/calender_js/list/main.css') }}" />
    <style>
        .ti-calendar:before {
            position: absolute;
            bottom: 17px !important;
            right: 18px !important;
        }
        .fc-icon-chevron-left::before { content: ""; }
        .fc-icon-chevron-right::before { content: ""; }
        .fc-button { width: auto; }
        .sad-wrap { --sad-ink: #0f2744; --sad-muted: #5b6b7c; --sad-line: #e6ebf2; --sad-bg: #f4f7fb; --sad-accent: #1f6feb; --sad-male: #2563eb; --sad-female: #db2777; --sad-present: #059669; --sad-absent: #dc2626; }
        .sad-hero {
            background: linear-gradient(135deg, #0f2744 0%, #1a3a5c 48%, #1f6feb 140%);
            border-radius: 16px;
            color: #fff;
            padding: 22px 24px;
            margin-bottom: 20px;
        }
        .sad-hero h3 { color: #fff; margin: 0 0 6px; font-size: 22px; font-weight: 700; }
        .sad-hero p { margin: 0; opacity: .85; font-size: 13px; }
        .sad-kpi {
            background: #fff;
            border: 1px solid var(--sad-line);
            border-radius: 14px;
            padding: 18px 18px 14px;
            height: 100%;
            box-shadow: 0 8px 24px rgba(15, 39, 68, .04);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .sad-kpi:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(15, 39, 68, .08); }
        .sad-kpi .label { color: var(--sad-muted); font-size: 12px; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 6px; }
        .sad-kpi .value { color: var(--sad-ink); font-size: 30px; font-weight: 700; line-height: 1.1; margin-bottom: 10px; }
        .sad-kpi .mf { display: flex; gap: 8px; flex-wrap: wrap; }
        .sad-pill {
            display: inline-flex; align-items: center; gap: 6px;
            border-radius: 999px; padding: 4px 10px; font-size: 12px; font-weight: 600;
            background: var(--sad-bg); color: var(--sad-ink);
        }
        .sad-pill.m { background: rgba(37,99,235,.1); color: var(--sad-male); }
        .sad-pill.f { background: rgba(219,39,119,.1); color: var(--sad-female); }
        .sad-panel {
            background: #fff;
            border: 1px solid var(--sad-line);
            border-radius: 14px;
            padding: 18px;
            height: 100%;
            box-shadow: 0 8px 24px rgba(15, 39, 68, .04);
        }
        .sad-panel h4 {
            font-size: 16px; font-weight: 700; color: var(--sad-ink); margin: 0 0 4px;
        }
        .sad-panel .sub { color: var(--sad-muted); font-size: 12px; margin-bottom: 14px; }
        .sad-att-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 10px; }
        .sad-att-card {
            border-radius: 12px; padding: 12px; background: var(--sad-bg); text-align: center;
        }
        .sad-att-card .n { font-size: 22px; font-weight: 700; color: var(--sad-ink); }
        .sad-att-card .t { font-size: 11px; color: var(--sad-muted); text-transform: uppercase; letter-spacing: .03em; }
        .sad-att-card.present .n { color: var(--sad-present); }
        .sad-att-card.absent .n { color: var(--sad-absent); }
        .sad-att-card.rate .n { color: var(--sad-accent); }
        .sad-progress {
            height: 8px; border-radius: 999px; background: #e8eef6; overflow: hidden; margin-top: 14px;
        }
        .sad-progress > span {
            display: block; height: 100%; border-radius: 999px;
            background: linear-gradient(90deg, #059669, #1f6feb);
        }
        .sad-table-wrap { max-height: 340px; overflow: auto; border: 1px solid var(--sad-line); border-radius: 10px; }
        .sad-table { width: 100%; margin: 0; }
        .sad-table thead th {
            position: sticky; top: 0; background: #f8fafc; z-index: 1;
            font-size: 11px; text-transform: uppercase; letter-spacing: .04em;
            color: var(--sad-muted); border-bottom: 1px solid var(--sad-line); padding: 10px 12px;
        }
        .sad-table tbody td {
            padding: 10px 12px; border-bottom: 1px solid #f0f3f7; font-size: 13px; color: var(--sad-ink);
        }
        .sad-table tbody tr:last-child td { border-bottom: 0; }
        .sad-bar {
            height: 6px; border-radius: 999px; background: #eef2f7; overflow: hidden; min-width: 70px;
        }
        .sad-bar > i {
            display: block; height: 100%; border-radius: 999px;
            background: linear-gradient(90deg, #2563eb, #7c3aed);
        }
        .sad-mini { font-size: 12px; color: var(--sad-muted); }
        @media (max-width: 767px) {
            .sad-att-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .sad-kpi .value { font-size: 26px; }
        }
    </style>
@endpush

@section('mainContent')
    <div class="sad-wrap">
        <section class="mb-20">
            <div class="container-fluid p-0">
                <div class="sad-hero">
                    <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:12px;">
                        <div>
                            @if (isSubscriptionEnabled() && auth()->user()->role_id == 1 && saasDomain() != 'school')
                                <h3>@lang('dashboard.welcome') — {{ @Auth::user()->school->school_name }}</h3>
                                <p>
                                    {{ @Auth::user()->roles->name }} ·
                                    @lang('dashboard.active_package'): {{ @$package_info['package_name'] }} ·
                                    @lang('dashboard.remain_days'): {{ @$package_info['remaining_days'] }} ·
                                    @lang('dashboard.student'): {{ $a['students']['total'] }} / {{ @$package_info['student_quantity'] }} ·
                                    @lang('common.staff'): {{ $a['staff']['total'] }} / {{ @$package_info['staff_quantity'] }}
                                </p>
                            @else
                                <h3>@lang('dashboard.welcome') — {{ @Auth::user()->school->school_name }}</h3>
                                <p>{{ @Auth::user()->roles->name }} · @lang('dashboard.school_management_overview') · {{ $a['asOf'] }}</p>
                            @endif
                        </div>
                        <div class="d-flex" style="gap:8px; flex-wrap:wrap;">
                            <span class="sad-pill" style="background:rgba(255,255,255,.14);color:#fff;">@lang('common.class'): {{ $a['classCount'] }}</span>
                            <span class="sad-pill" style="background:rgba(255,255,255,.14);color:#fff;">@lang('common.section'): {{ $a['sectionCount'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="row row-gap-24">
                    <div class="col-xl-3 col-md-6">
                        <a href="{{ route('student_list') }}" class="d-block text-decoration-none">
                            <div class="sad-kpi">
                                <div class="label">@lang('dashboard.total_students')</div>
                                <div class="value">{{ number_format($a['students']['total']) }}</div>
                                <div class="mf">
                                    <span class="sad-pill m">M {{ number_format($a['students']['male']) }}</span>
                                    <span class="sad-pill f">F {{ number_format($a['students']['female']) }}</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="{{ route('staff_directory') }}" class="d-block text-decoration-none">
                            <div class="sad-kpi">
                                <div class="label">@lang('dashboard.total_teachers')</div>
                                <div class="value">{{ number_format($a['teachers']['total']) }}</div>
                                <div class="mf">
                                    <span class="sad-pill m">M {{ number_format($a['teachers']['male']) }}</span>
                                    <span class="sad-pill f">F {{ number_format($a['teachers']['female']) }}</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <a href="{{ route('staff_directory') }}" class="d-block text-decoration-none">
                            <div class="sad-kpi">
                                <div class="label">@lang('dashboard.total_staffs')</div>
                                <div class="value">{{ number_format($a['staff']['total']) }}</div>
                                <div class="mf">
                                    <span class="sad-pill m">M {{ number_format($a['staff']['male']) }}</span>
                                    <span class="sad-pill f">F {{ number_format($a['staff']['female']) }}</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="sad-kpi">
                            <div class="label">@lang('dashboard.leadership')</div>
                            <div class="value" style="font-size:18px; margin-bottom:12px;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="sad-mini">@lang('dashboard.directors')</span>
                                    <strong>{{ number_format($a['directors']['total']) }}</strong>
                                </div>
                                <div class="mf mb-2">
                                    <span class="sad-pill m">M {{ number_format($a['directors']['male']) }}</span>
                                    <span class="sad-pill f">F {{ number_format($a['directors']['female']) }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="sad-mini">@lang('dashboard.vice_directors')</span>
                                    <strong>{{ number_format($a['viceDirectors']['total']) }}</strong>
                                </div>
                                <div class="mf">
                                    <span class="sad-pill m">M {{ number_format($a['viceDirectors']['male']) }}</span>
                                    <span class="sad-pill f">F {{ number_format($a['viceDirectors']['female']) }}</span>
                                </div>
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
                        <div class="sad-panel">
                            <h4>@lang('dashboard.daily_attendance')</h4>
                            <div class="sub">{{ $a['asOf'] }} · @lang('dashboard.student_attendance_summary')</div>
                            <div class="sad-att-grid">
                                <div class="sad-att-card present">
                                    <div class="n">{{ number_format($a['attendanceDaily']['present']) }}</div>
                                    <div class="t">@lang('student.present')</div>
                                </div>
                                <div class="sad-att-card absent">
                                    <div class="n">{{ number_format($a['attendanceDaily']['absent']) }}</div>
                                    <div class="t">@lang('student.absent')</div>
                                </div>
                                <div class="sad-att-card">
                                    <div class="n">{{ number_format($a['attendanceDaily']['total']) }}</div>
                                    <div class="t">@lang('common.total')</div>
                                </div>
                                <div class="sad-att-card rate">
                                    <div class="n">{{ $a['attendanceDaily']['percent'] }}%</div>
                                    <div class="t">@lang('dashboard.attendance_rate')</div>
                                </div>
                            </div>
                            <div class="sad-progress"><span style="width: {{ min(100, $a['attendanceDaily']['percent']) }}%;"></span></div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="sad-panel">
                            <h4>@lang('dashboard.weekly_attendance')</h4>
                            <div class="sub">@lang('dashboard.last_7_days') · @lang('dashboard.student_attendance_summary')</div>
                            <div class="sad-att-grid">
                                <div class="sad-att-card present">
                                    <div class="n">{{ number_format($a['attendanceWeekly']['present']) }}</div>
                                    <div class="t">@lang('student.present')</div>
                                </div>
                                <div class="sad-att-card absent">
                                    <div class="n">{{ number_format($a['attendanceWeekly']['absent']) }}</div>
                                    <div class="t">@lang('student.absent')</div>
                                </div>
                                <div class="sad-att-card">
                                    <div class="n">{{ number_format($a['attendanceWeekly']['total']) }}</div>
                                    <div class="t">@lang('common.total')</div>
                                </div>
                                <div class="sad-att-card rate">
                                    <div class="n">{{ $a['attendanceWeekly']['percent'] }}%</div>
                                    <div class="t">@lang('dashboard.attendance_rate')</div>
                                </div>
                            </div>
                            <div class="sad-progress"><span style="width: {{ min(100, $a['attendanceWeekly']['percent']) }}%;"></span></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-20">
            <div class="container-fluid p-0">
                <div class="row row-gap-24">
                    <div class="col-lg-6">
                        <div class="sad-panel">
                            <h4>@lang('dashboard.class_statistics')</h4>
                            <div class="sub">{{ $a['classCount'] }} @lang('dashboard.classes') · @lang('dashboard.students_by_class_mf')</div>
                            <div class="sad-table-wrap">
                                <table class="sad-table">
                                    <thead>
                                        <tr>
                                            <th>@lang('common.class')</th>
                                            <th>@lang('common.total')</th>
                                            <th>M</th>
                                            <th>F</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($a['classes'] as $class)
                                            @php $max = max(1, $a['students']['total']); $pct = round(($class['total'] / $max) * 100); @endphp
                                            <tr>
                                                <td>{{ $class['name'] }}</td>
                                                <td><strong>{{ $class['total'] }}</strong></td>
                                                <td>{{ $class['male'] }}</td>
                                                <td>{{ $class['female'] }}</td>
                                                <td><div class="sad-bar"><i style="width:{{ $pct }}%"></i></div></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center sad-mini">@lang('common.no_data_available_in_table')</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="sad-panel">
                            <h4>@lang('dashboard.section_statistics')</h4>
                            <div class="sub">{{ $a['sectionCount'] }} @lang('dashboard.sections') · @lang('dashboard.students_by_section_mf')</div>
                            <div class="sad-table-wrap">
                                <table class="sad-table">
                                    <thead>
                                        <tr>
                                            <th>@lang('common.section')</th>
                                            <th>@lang('common.total')</th>
                                            <th>M</th>
                                            <th>F</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($a['sections'] as $section)
                                            @php $max = max(1, $a['students']['total']); $pct = round(($section['total'] / $max) * 100); @endphp
                                            <tr>
                                                <td>{{ $section['name'] }}</td>
                                                <td><strong>{{ $section['total'] }}</strong></td>
                                                <td>{{ $section['male'] }}</td>
                                                <td>{{ $section['female'] }}</td>
                                                <td><div class="sad-bar"><i style="width:{{ $pct }}%"></i></div></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center sad-mini">@lang('common.no_data_available_in_table')</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="row">
            <div class="col-md-6">
                @if (userPermission('notice-board'))
                    <section>
                        <div class="container-fluid p-0">
                            <div class="white-box">
                                <div class="row">
                                    <div class="col-lg-6 col-7">
                                        <div class="main-title">
                                            <h3 class="mb-15">@lang('communicate.notice_board')</h3>
                                        </div>
                                    </div>
                                    @if (userPermission('add-notice'))
                                        <div class="col-lg-6 col-5 ml-auto pull-right text-right text-nowrap">
                                            <a href="{{ route('add-notice') }}" class="primary-btn small fix-gr-bg">
                                                <span class="ti-plus pr-2"></span> @lang('common.add')
                                            </a>
                                        </div>
                                    @endif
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
                                                @if (isset($notices))
                                                    @foreach ($notices as $notice)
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
                                                    @endforeach
                                                @endif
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
                                                <div class="col-lg-12" id="sibling_class_div">
                                                    <div class="primary_input">
                                                        <label class="primary_input_label" for="">@lang('dashboard.to_do_title') *<span></span></label>
                                                        <input class="primary_input_field form-control" type="text" name="todo_title" id="todo_title">
                                                        <span class="modal_input_validation red_alert"></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row mt-30">
                                                <div class="col-lg-12">
                                                    <div class="no-gutters input-right-icon">
                                                        <div class="col">
                                                            <div class="primary_input">
                                                                <label class="primary_input_label" for="">@lang('common.date') <span></span></label>
                                                                <input class="read-only-input primary_input_field primary_input_field date form-control form-control{{ $errors->has('date') ? ' is-invalid' : '' }}"
                                                                    id="startDate" type="text" autocomplete="off" readonly="true" name="date"
                                                                    value="{{ date('m/d/Y') }}"><i class="ti-calendar" id="start-date-icon"></i>
                                                                @if ($errors->has('date'))
                                                                    <span class="text-danger">{{ $errors->first('date') }}</span>
                                                                @endif
                                                            </div>
                                                        </div>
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
                <div class="row h-100">
                    <div class="col-lg-12">
                        <div class="white-box school-table h-100">
                            @if (userPermission('to-do-list'))
                                <div class="row">
                                    <div class="col-lg-6 col-md-6 col-6">
                                        <div class="main-title">
                                            <h3 class="mb-15">@lang('dashboard.to_do_list')</h3>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 text-right col-md-6 col-6">
                                        <a href="#" data-toggle="modal" class="primary-btn small fix-gr-bg" data-target="#add_to_do"
                                            title="Add To Do" data-modal-size="modal-md">
                                            <span class="ti-plus pr-2"></span> @lang('common.add')
                                        </a>
                                    </div>
                                </div>
                            @endif
                            <div class="row to-do-list mb-20">
                                <div class="col-md-12 d-flex align-items-center justify-content-between ">
                                    <button class="primary-btn small fix-gr-bg" id="toDoList">@lang('dashboard.incomplete')</button>
                                    <button class="primary-btn small tr-bg" id="toDoListsCompleted">@lang('dashboard.completed')</button>
                                </div>
                            </div>
                            <input type="hidden" id="url" value="{{ url('/') }}">
                            <div class="toDoList">
                                @if (count(@$toDos->where('complete_status', 'P')) > 0)
                                    @foreach ($toDos->where('complete_status', 'P') as $toDoList)
                                        <div class="single-to-do d-flex justify-content-between toDoList" id="to_do_list_div{{ @$toDoList->id }}">
                                            <div>
                                                <input type="checkbox" id="midterm{{ @$toDoList->id }}" class="common-checkbox complete_task"
                                                    name="complete_task" value="{{ @$toDoList->id }}">
                                                <label for="midterm{{ @$toDoList->id }}">
                                                    <input type="hidden" id="id" value="{{ @$toDoList->id }}">
                                                    <input type="hidden" id="url" value="{{ url('/') }}">
                                                    <h5 class="d-inline">{{ @$toDoList->todo_title }}</h5>
                                                    <p>{{ $toDoList->date != '' ? dateConvert(@$toDoList->date) : '' }}</p>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="single-to-do d-flex justify-content-between">@lang('dashboard.no_do_lists_assigned_yet')</div>
                                @endif
                            </div>
                            <div class="toDoListsCompleted">
                                @if (count(@$toDos->where('complete_status', 'C')) > 0)
                                    @foreach ($toDos->where('complete_status', 'C') as $toDoListsCompleted)
                                        <div class="single-to-do d-flex justify-content-between" id="to_do_list_div{{ @$toDoListsCompleted->id }}">
                                            <div>
                                                <h5 class="d-inline">{{ @$toDoListsCompleted->todo_title }}</h5>
                                                <p>{{ @$toDoListsCompleted->date != '' ? dateConvert(@$toDoListsCompleted->date) : '' }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="single-to-do d-flex justify-content-between">@lang('dashboard.no_do_lists_assigned_yet')</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <section class="mt-40">
            <div class="container-fluid p-0">
                <div class="row">
                    @if (userPermission('calender-section'))
                        <div class="col-lg-12 col-xl-12">
                            <div class="row">
                                <div class="col-lg-12">
                                    @include('backEnd.communicate.commonAcademicCalendar')
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <div id="fullCalModal" class="modal fade">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 id="modalTitle" class="modal-title"></h4>
                        <button type="button" class="close" data-dismiss="modal">
                            <span aria-hidden="true">×</span> <span class="sr-only">@lang('common.close')</span>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <img src="" alt="There are no image" id="image" class="" height="150" width="auto">
                        <div id="modalBody"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.close')</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@include('backEnd.partials.date_picker_css_js')
@include('backEnd.communicate.academic_calendar_css_js')
@section('script')
    <script type="text/javascript" src="{{ asset('public/backEnd/') }}/vendors/js/fullcalendar.min.js"></script>
    <script src="{{ asset('public/backEnd/vendors/js/fullcalendar-locale-all.js') }}"></script>
    <script type="text/javascript">
        if ($('.common-calendar').length) {
            $('.common-calendar').fullCalendar({
                locale: _locale,
                rtl: _rtl,
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaWeek,agendaDay'
                },
                eventClick: function(event, jsEvent, view) {
                    $('#modalTitle').html(event.title);
                    let url = event.url;
                    if (!url) {
                        $('#image').addClass('d-none');
                    }
                    if (url && url.includes('lead')) {
                        $('#image').addClass('d-none');
                        $('#modalBody').html(event.description);
                    } else if (url) {
                        $('#image').attr('src', event.url);
                    }
                    $('#fullCalModal').modal();
                    return false;
                },
                height: 650,
                events: <?php echo json_encode($calendar_events); ?>,
            });
        }
    </script>
@endsection
