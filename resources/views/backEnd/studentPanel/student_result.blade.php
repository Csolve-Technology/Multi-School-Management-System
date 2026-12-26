@extends('backEnd.master')
@section('title')
    @lang('reports.result')
@endsection

@push('css')
<style>
    .sr-page { margin-bottom: 40px; }
    .sr-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 22px 24px;
        border-radius: 18px;
        background: linear-gradient(135deg, #415094 0%, #6d7ad6 58%, #7eb6ff 100%);
        color: #fff;
        margin-bottom: 18px;
        box-shadow: 0 14px 30px rgba(65, 80, 148, 0.18);
    }
    .sr-hero-main { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .sr-avatar {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        object-fit: cover;
        border: 2px solid rgba(255,255,255,0.7);
        background: #fff;
    }
    .sr-hero h2 { margin: 0 0 4px; color: #fff; font-size: 22px; }
    .sr-hero p { margin: 0; color: rgba(255,255,255,0.86); }
    .sr-hero-meta { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
    .sr-chip {
        background: rgba(255,255,255,0.16);
        border: 1px solid rgba(255,255,255,0.22);
        border-radius: 999px;
        padding: 6px 12px;
        font-size: 12px;
        white-space: nowrap;
    }
    .sr-shell {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 10px 28px rgba(31, 42, 88, 0.06);
        padding: 18px;
    }
    .sr-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        padding: 6px;
        background: #f4f6fb;
        border-radius: 14px;
        margin-bottom: 18px;
    }
    .sr-tab {
        border: 0;
        background: transparent;
        color: #5d6486;
        border-radius: 10px;
        padding: 12px 14px;
        font-weight: 600;
        cursor: pointer;
    }
    .sr-tab.active {
        background: #fff;
        color: #415094;
        box-shadow: 0 6px 16px rgba(65, 80, 148, 0.12);
    }
    .sr-pane { display: none; }
    .sr-pane.active { display: block; }
    .sr-pane-note { color: #6c7293; margin: 0 0 16px; }
    .sr-page .ca-page { margin-bottom: 0; }
    .sr-page .ca-hero { display: none; }
    .sr-page .ca-card {
        box-shadow: 0 8px 18px rgba(31, 42, 88, 0.04);
    }
    .sr-class-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 16px;
        border: 0;
    }
    .sr-class-tabs .nav-link {
        border: 1px solid #e4e7f2;
        border-radius: 999px;
        color: #415094;
        padding: 6px 12px;
    }
    .sr-class-tabs .nav-link.active {
        background: #415094;
        border-color: #415094;
        color: #fff;
    }
    .sr-exam-card {
        border: 1px solid #eceef6;
        border-radius: 16px;
        overflow: hidden;
        margin-bottom: 16px;
        background: #fff;
    }
    .sr-exam-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: center;
        padding: 16px 18px;
        background: linear-gradient(180deg, #f8f9ff 0%, #fff 100%);
    }
    .sr-kicker {
        margin: 0 0 4px;
        color: #7a7f9a;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .sr-exam-head h3 { margin: 0; font-size: 20px; }
    .sr-rank-badge {
        min-width: 92px;
        text-align: center;
        background: #415094;
        color: #fff;
        border-radius: 14px;
        padding: 8px 12px;
    }
    .sr-rank-badge span { display: block; font-size: 11px; opacity: 0.85; }
    .sr-rank-badge strong { font-size: 22px; line-height: 1.1; }
    .sr-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .sr-table {
        width: 100%;
        min-width: 520px;
        border-collapse: collapse;
    }
    .sr-table th,
    .sr-table td {
        padding: 12px 16px;
        border-top: 1px solid #f0f2f8;
        white-space: nowrap;
        vertical-align: middle;
    }
    .sr-table th {
        color: #415094;
        font-size: 12px;
        text-transform: uppercase;
        background: #fbfbfe;
    }
    .sr-table td small { color: #7a7f9a; margin-left: 4px; }
    .sr-status {
        display: inline-block;
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 600;
    }
    .sr-status.is-pass { background: #e8f8f0; color: #1f9d63; }
    .sr-status.is-fail { background: #fdecee; color: #d6455d; }
    .sr-exam-foot {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        padding: 14px 18px 16px;
        background: #f8f9fd;
    }
    .sr-exam-foot div {
        min-width: 140px;
        background: #fff;
        border-radius: 12px;
        padding: 10px 12px;
        border: 1px solid #eceef6;
    }
    .sr-exam-foot span { display: block; color: #7a7f9a; font-size: 12px; }
    .sr-exam-foot strong { font-size: 16px; color: #2f3658; }
    .sr-exam-foot strong.is-pass { color: #1f9d63; }
    .sr-exam-foot strong.is-fail { color: #d6455d; }
    .sr-empty {
        border: 1px dashed #d7dced;
        border-radius: 14px;
        padding: 18px;
        color: #6c7293;
        background: #fbfbfe;
    }
    @media (max-width: 767px) {
        .sr-hero { flex-direction: column; align-items: flex-start; padding: 16px; }
        .sr-hero-meta { justify-content: flex-start; }
        .sr-shell { padding: 12px; }
        .sr-tab { padding: 10px 8px; font-size: 13px; }
        .sr-exam-head { align-items: flex-start; }
        .sr-page .ca-grid { grid-template-columns: 1fr; }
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

    <section class="student-details sr-page">
        @if (moduleStatusCheck('University'))
            @includeIf('university::exam.student_exam_tab')
        @else
            @php
                $resultRecord = $records->firstWhere('is_default', 1) ?: $records->first();
                $studentPhoto = $student_detail->student_photo;
                $studentPhotoUrl = $studentPhoto && file_exists($studentPhoto)
                    ? asset($studentPhoto)
                    : asset('public/uploads/staff/demo/student.jpg');
            @endphp
            <div class="sr-hero">
                <div class="sr-hero-main">
                    <img class="sr-avatar" src="{{ $studentPhotoUrl }}" alt="">
                    <div>
                        <h2>{{ $student_detail->displayFullName() }}</h2>
                        <p>@lang('exam.student_result_hint')</p>
                    </div>
                </div>
                <div class="sr-hero-meta">
                    @if ($resultRecord)
                        <span class="sr-chip">{{ optional($resultRecord->class)->class_name }} ({{ optional($resultRecord->section)->section_name }})</span>
                    @endif
                    @if ($student_detail->roll_no)
                        <span class="sr-chip">@lang('student.roll_no'): {{ $student_detail->roll_no }}</span>
                    @endif
                </div>
            </div>

            <div class="sr-shell">
                <div class="sr-tabs" role="tablist">
                    <button type="button" class="sr-tab active" data-sr-tab="continuous" role="tab" aria-selected="true">
                        @lang('exam.continuous_assessment_tab')
                    </button>
                    <button type="button" class="sr-tab" data-sr-tab="marks" role="tab" aria-selected="false">
                        @lang('exam.marks_and_rank')
                    </button>
                </div>

                <div class="sr-pane active" id="sr-pane-continuous" role="tabpanel">
                    @include('backEnd.studentInformation.inc._continuous_assessment')
                </div>

                <div class="sr-pane" id="sr-pane-marks" role="tabpanel">
                    <p class="sr-pane-note">@lang('exam.marks_and_rank_hint')</p>
                    @include('backEnd.studentPanel.partials.student_result_marks')
                </div>
            </div>
        @endif
    </section>
@endsection

@push('script')
<script>
    (function () {
        var tabs = document.querySelectorAll('.sr-tab');
        if (!tabs.length) {
            return;
        }
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var target = tab.getAttribute('data-sr-tab');
                tabs.forEach(function (item) {
                    var selected = item === tab;
                    item.classList.toggle('active', selected);
                    item.setAttribute('aria-selected', selected ? 'true' : 'false');
                });
                document.querySelectorAll('.sr-pane').forEach(function (pane) {
                    pane.classList.toggle('active', pane.id === 'sr-pane-' + target);
                });
            });
        });
    })();
</script>
@endpush
