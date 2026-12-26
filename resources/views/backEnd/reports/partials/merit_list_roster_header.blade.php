@php
    $rosterLogo = function_exists('get_logo')
        ? get_logo()
        : asset(generalSetting()->logo ?: 'public/uploads/settings/logo.png');
@endphp
<div class="roster-report-header">
    <div class="roster-report-brand">
        <img class="roster-report-logo" src="{{ $rosterLogo }}" alt="{{ generalSetting()->school_name }}">
        <div class="roster-report-school">
            <h3>{{ generalSetting()->school_name }}</h3>
            <p>{{ generalSetting()->address }}</p>
            <p>@lang('common.email'): {{ generalSetting()->email }} , @lang('common.phone'): {{ generalSetting()->phone }}</p>
        </div>
    </div>
    <div class="roster-report-meta">
        <div>
            <h4>@lang('reports.roster_title')</h4>
            <p>@lang('reports.academic_year') : <strong>{{ @$class->academic->year ?: @generalSetting()->academic_Year->year }}</strong></p>
            <p>@lang('reports.exam') : <strong>{{ $exam_name }}</strong></p>
            <p>@lang('common.class') : <strong>{{ $class_name }}</strong></p>
            <p>@lang('common.section') : <strong>{{ $section->section_name }}</strong></p>
        </div>
        <div>
            <h4>@lang('common.subjects')</h4>
            <ul class="roster-report-subjects">
                @foreach($rosterSubjects as $subject)
                    <li>{{ optional($subject->subject)->subject_name }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
