@php
    $continuousAssessments = app(\App\Services\StudentContinuousAssessment::class)->forStudent($student_detail);
@endphp
<style>
    .ca-page { margin-bottom: 28px; }
    .ca-hero {
        background: linear-gradient(135deg, #f7f8ff 0%, #eef7ff 100%);
        border-radius: 16px;
        padding: 18px 20px;
        margin-bottom: 16px;
    }
    .ca-hero h3 { margin: 0 0 4px; }
    .ca-hero p { margin: 0; color: #6c7293; }
    .ca-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 14px;
    }
    .ca-card {
        border: 1px solid #ececf3;
        border-radius: 14px;
        padding: 14px;
        background: #fff;
    }
    .ca-card h4 { font-size: 16px; margin: 0 0 6px; }
    .ca-total { color: #415094; font-weight: 600; margin-bottom: 8px; }
    .ca-bar {
        height: 6px;
        border-radius: 999px;
        background: #eef0f7;
        overflow: hidden;
        margin-bottom: 10px;
    }
    .ca-bar span {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #415094, #6c7ae0);
    }
    .ca-part {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        padding: 6px 0;
        border-top: 1px solid #f1f2f6;
        font-size: 13px;
    }
    .ca-empty { color: #828bb2; }
    @media (max-width: 767px) {
        .ca-grid { grid-template-columns: 1fr; }
        .ca-hero { padding: 14px; }
    }
</style>
<div class="ca-page">
    <div class="ca-hero">
        <h3>@lang('exam.continuous_assessment')</h3>
        <p>@lang('exam.continuous_assessment_hint')</p>
    </div>
    @forelse ($continuousAssessments as $assessment)
        <div class="mb-20">
            <h4 class="mb-10">
                {{ $assessment['term'] }}
                @if ($assessment['record'])
                    <small>{{ optional($assessment['record']->class)->class_name }} ({{ optional($assessment['record']->section)->section_name }})</small>
                @endif
            </h4>
            <div class="ca-grid">
                @foreach ($assessment['subjects'] as $subject)
                    <article class="ca-card">
                        <h4>{{ $subject['subject'] }}</h4>
                        @php
                            $subjectPercent = $subject['full'] > 0 ? min(100, round(($subject['obtained'] / $subject['full']) * 100)) : 0;
                        @endphp
                        <div class="ca-total">
                            {{ rtrim(rtrim(number_format($subject['obtained'], 2, '.', ''), '0'), '.') }}
                            /
                            {{ rtrim(rtrim(number_format($subject['full'], 2, '.', ''), '0'), '.') }}
                            @if (!empty($subject['absent']))
                                <span class="ca-empty"> · @lang('exam.absent')</span>
                            @endif
                        </div>
                        <div class="ca-bar" aria-hidden="true"><span style="width: {{ $subjectPercent }}%"></span></div>
                        @foreach ($subject['parts'] as $part)
                            <div class="ca-part">
                                <span>{{ $part['title'] }}</span>
                                <strong>
                                    {{ $part['mark'] }}
                                    @if ($part['full'] !== null)
                                        / {{ $part['full'] }}
                                    @endif
                                </strong>
                            </div>
                        @endforeach
                        @if (!empty($subject['remarks']))
                            <div class="ca-part"><span>@lang('reports.remarks')</span><strong>{{ $subject['remarks'] }}</strong></div>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    @empty
        <p class="ca-empty">@lang('exam.continuous_assessment_empty')</p>
    @endforelse
</div>
