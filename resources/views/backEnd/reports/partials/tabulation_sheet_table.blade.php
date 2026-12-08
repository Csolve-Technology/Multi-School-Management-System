@php
    $showGpa = @generalSetting()->result_type != 'mark';
    $subjectCount = $tabulationSubjects->count();
    if (!function_exists('aioTabMark')) {
        function aioTabMark($value) {
            if ($value === null || $value === '') {
                return null;
            }

            return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        }
    }
@endphp
<style>
    .aio-tab {
        width: 100%;
        max-width: 100%;
    }
    .aio-tab-summary,
    .aio-tab-subject-block {
        width: 100%;
        margin: 0 0 22px;
        border: 1px solid rgba(130, 139, 178, 0.25);
        border-radius: 10px;
        overflow: hidden;
        background: #fff;
    }
    .aio-tab-summary__head,
    .aio-tab-subject-block__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 14px;
        background: var(--base_color, #415094);
        color: #fff;
    }
    .aio-tab-summary__head h5,
    .aio-tab-subject-block__head h5 {
        margin: 0;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.01em;
        color: #fff;
    }
    .aio-tab-subject-block__meta {
        font-size: 11px;
        opacity: 0.92;
        font-weight: 500;
        color: #fff;
    }
    .aio-tab-scroll {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .aio-tab-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: auto;
        font-size: 12px;
        margin: 0;
        min-width: 100%;
    }
    .aio-tab-table th,
    .aio-tab-table td {
        border: 1px solid rgba(130, 139, 178, 0.22);
        text-align: center;
        vertical-align: middle;
        padding: 7px 6px;
        color: #828bb2;
        background: #fff;
    }
    .aio-tab-table thead th {
        background: rgba(65, 80, 148, 0.06);
        color: var(--base_color, #415094);
        font-weight: 600;
        font-size: 11px;
        white-space: nowrap;
    }
    .aio-tab-table .aio-tab-name {
        text-align: left !important;
        min-width: 140px;
        max-width: 220px;
        font-weight: 600;
        color: var(--base_color, #415094);
        white-space: normal;
        word-break: break-word;
    }
    .aio-tab-table .aio-tab-roll {
        width: 52px;
        min-width: 48px;
    }
    .aio-tab-table .aio-tab-part {
        min-width: 52px;
    }
    .aio-tab-table .aio-tab-total {
        min-width: 58px;
        background: rgba(65, 80, 148, 0.04);
        font-weight: 700;
        color: var(--base_color, #415094);
    }
    .aio-tab-table tbody tr:nth-child(even) td {
        background: #fafbff;
    }
    .aio-tab-table tbody tr:nth-child(even) td.aio-tab-total {
        background: rgba(65, 80, 148, 0.06);
    }
    .aio-tab-mark { font-weight: 600; color: var(--base_color, #415094); }
    .aio-tab-absent { color: #ff3535; font-weight: 700; }
    .aio-tab-empty { color: #a0a8b8; }
    .aio-tab-grade {
        display: block;
        font-size: 10px;
        color: #828bb2;
        font-weight: 500;
        margin-top: 2px;
    }
    @media print {
        .aio-tab-summary,
        .aio-tab-subject-block {
            box-shadow: none;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .aio-tab-scroll { overflow: visible; }
    }
</style>

<div class="aio-tab">
    <div class="aio-tab-summary">
        <div class="aio-tab-summary__head">
            <h5>@lang('exam.total_mark')</h5>
        </div>
        <div class="aio-tab-scroll">
            <table class="aio-tab-table">
                <thead>
                    <tr>
                        <th class="aio-tab-name">@lang('common.name')</th>
                        <th class="aio-tab-roll">@lang('student.roll_no')</th>
                        @foreach($tabulationSubjects as $subject)
                            <th title="{{ optional($subject->subject)->subject_name }}">
                                {{ \Illuminate\Support\Str::limit(optional($subject->subject)->subject_name, 14) }}
                            </th>
                        @endforeach
                        <th class="aio-tab-total">@lang('exam.total_mark')</th>
                        <th class="aio-tab-total">@lang('exam.average')</th>
                        @if ($showGpa)
                            <th>@lang('exam.gpa')</th>
                            <th>@lang('reports.result')</th>
                            <th>@lang('exam.position')</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($tabulationRows as $row)
                        <tr>
                            <td class="aio-tab-name">{{ $row['name'] }}</td>
                            <td class="aio-tab-roll">{{ $row['roll_no'] }}</td>
                            @foreach($tabulationSubjects as $subject)
                                @php $cell = $row['subjects'][(int) $subject->subject_id] ?? null; @endphp
                                <td>
                                    @if (!empty($cell['is_absent']))
                                        <span class="aio-tab-absent">AB</span>
                                    @elseif ($cell && $cell['total'] !== null)
                                        <span class="aio-tab-mark">{{ aioTabMark($cell['total']) }}</span>
                                        @if ($showGpa && !empty($cell['grade']))
                                            <span class="aio-tab-grade">{{ $cell['grade'] }}</span>
                                        @endif
                                    @else
                                        <span class="aio-tab-empty">—</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="aio-tab-total">
                                @if ($row['total_marks'] === null)
                                    <span class="aio-tab-empty">—</span>
                                @else
                                    {{ aioTabMark($row['total_marks']) }}
                                @endif
                            </td>
                            <td class="aio-tab-total">
                                @if (($row['average'] ?? null) === null)
                                    <span class="aio-tab-empty">—</span>
                                @else
                                    {{ aioTabMark($row['average']) }}
                                @endif
                            </td>
                            @if ($showGpa)
                                <td>
                                    @if ($row['gpa'] === null)
                                        <span class="aio-tab-empty">—</span>
                                    @else
                                        {{ number_format((float) $row['gpa'], 2) }}
                                    @endif
                                </td>
                                <td>
                                    @if (!empty($row['failed']))
                                        <span class="aio-tab-absent">{{ optional($fail_grade_name)->grade_name ?? 'F' }}</span>
                                    @elseif ($row['gpa'] === null)
                                        <span class="aio-tab-empty">—</span>
                                    @else
                                        {{ function_exists('gradeName') ? gradeName($row['gpa']) : '' }}
                                    @endif
                                </td>
                                <td>{{ $row['position'] ?? '—' }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 3 + $subjectCount + ($showGpa ? 4 : 1) }}" class="text-center">
                                @lang('common.no_data_available_in_table')
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach($tabulationSubjects as $subject)
        @php
            $subId = (int) $subject->subject_id;
            $partHeaders = [];
            foreach ($tabulationRows as $probeRow) {
                if (!empty($probeRow['subjects'][$subId]['parts'])) {
                    $partHeaders = $probeRow['subjects'][$subId]['parts'];
                    break;
                }
            }
            if (!$partHeaders && isset($setups_by_subject)) {
                $partHeaders = collect($setups_by_subject->get($subId, []))->map(function ($s) {
                    return [
                        'setup_id' => (int) $s->id,
                        'title' => $s->exam_title,
                        'full_mark' => (float) $s->exam_mark,
                    ];
                })->all();
            }
        @endphp
        <div class="aio-tab-subject-block">
            <div class="aio-tab-subject-block__head">
                <h5>{{ optional($subject->subject)->subject_name }}</h5>
                <span class="aio-tab-subject-block__meta">
                    @if (!empty($partHeaders))
                        {{ collect($partHeaders)->map(fn ($p) => ($p['title'] ?? '') . ' (' . aioTabMark($p['full_mark'] ?? 0) . ')')->implode(' · ') }}
                    @endif
                </span>
            </div>
            <div class="aio-tab-scroll">
                <table class="aio-tab-table">
                    <thead>
                        <tr>
                            <th class="aio-tab-name">@lang('common.name')</th>
                            <th class="aio-tab-roll">@lang('student.roll_no')</th>
                            @foreach($partHeaders as $part)
                                <th class="aio-tab-part">
                                    {{ $part['title'] ?? '' }}
                                    @if (isset($part['full_mark']))
                                        <div class="aio-tab-grade">({{ aioTabMark($part['full_mark']) }})</div>
                                    @endif
                                </th>
                            @endforeach
                            <th class="aio-tab-total">@lang('exam.total_mark')</th>
                            @if ($showGpa)
                                <th>@lang('exam.gpa')</th>
                                <th>@lang('exam.grade')</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tabulationRows as $row)
                            @php $cell = $row['subjects'][$subId] ?? null; @endphp
                            <tr>
                                <td class="aio-tab-name">{{ $row['name'] }}</td>
                                <td class="aio-tab-roll">{{ $row['roll_no'] }}</td>
                                @foreach($partHeaders as $idx => $part)
                                    @php
                                        $p = $cell['parts'][$idx] ?? null;
                                        if ($p === null && !empty($cell['parts']) && isset($part['setup_id'])) {
                                            foreach ($cell['parts'] as $candidate) {
                                                if ((int) ($candidate['setup_id'] ?? 0) === (int) $part['setup_id']) {
                                                    $p = $candidate;
                                                    break;
                                                }
                                            }
                                        }
                                    @endphp
                                    <td>
                                        @if (!empty($p['is_absent']))
                                            <span class="aio-tab-absent">AB</span>
                                        @elseif ($p && $p['marks'] !== null)
                                            <span class="aio-tab-mark">{{ aioTabMark($p['marks']) }}</span>
                                        @else
                                            <span class="aio-tab-empty">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="aio-tab-total">
                                    @if (!empty($cell['is_absent']))
                                        <span class="aio-tab-absent">AB</span>
                                    @elseif ($cell && $cell['total'] !== null)
                                        {{ aioTabMark($cell['total']) }}
                                    @else
                                        <span class="aio-tab-empty">—</span>
                                    @endif
                                </td>
                                @if ($showGpa)
                                    <td>
                                        @if ($cell && $cell['gpa'] !== null)
                                            {{ number_format((float) $cell['gpa'], 2) }}
                                        @else
                                            <span class="aio-tab-empty">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($cell && !empty($cell['grade']))
                                            {{ $cell['grade'] }}
                                        @else
                                            <span class="aio-tab-empty">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>
