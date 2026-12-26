@php
    $formatRosterMark = function ($mark, $decimals = null) {
        if ($mark === null || $mark === '') {
            return '';
        }
        $mark = (float) $mark;
        if ($decimals !== null) {
            return number_format($mark, $decimals, '.', '');
        }
        return fmod($mark, 1.0) == 0.0 ? (string) (int) $mark : number_format($mark, 1, '.', '');
    };
    $rosterMarkClass = function ($mark) {
        if ($mark === null || $mark === '') {
            return '';
        }
        if ($mark < 50) {
            return 'roster-low';
        }
        if ($mark < 80) {
            return 'roster-mid';
        }
        return 'roster-high';
    };
    $subjectCount = isset($rosterSubjects) ? count($rosterSubjects) : 0;
@endphp
<div class="roster-sheet-wrap">
    <table class="roster-sheet">
        <colgroup>
            <col class="roster-col-index">
            <col class="roster-col-name">
            <col class="roster-col-sex">
            <col class="roster-col-quarter">
            @foreach($rosterSubjects as $subject)
                <col class="roster-col-subject">
            @endforeach
            <col class="roster-col-total">
            <col class="roster-col-average">
            <col class="roster-col-rank">
        </colgroup>
        <thead>
            <tr>
                <th>#</th>
                <th>@lang('common.name')</th>
                <th>@lang('reports.roster_sex')</th>
                <th>@lang('reports.roster_quarter')</th>
                @foreach($rosterSubjects as $subject)
                    <th>{{ optional($subject->subject)->subject_name }}</th>
                @endforeach
                <th>@lang('exam.total_mark')</th>
                <th>@lang('exam.average')</th>
                <th>@lang('reports.roster_rank')</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rosterRows as $row)
                @php
                    $examCount = count($row['exams']);
                    $rowSpan = $examCount + 1;
                    $groupClass = ($row['index'] % 2 === 0) ? 'roster-group-alt' : 'roster-group';
                @endphp
                @foreach($row['exams'] as $examIndex => $examRow)
                    <tr class="{{ $groupClass }}">
                        @if($examIndex === 0)
                            <td class="roster-sticky" rowspan="{{ $rowSpan }}">{{ $row['index'] }}</td>
                            <td class="roster-name roster-sticky-name" rowspan="{{ $rowSpan }}">{{ $row['name'] }}</td>
                            <td rowspan="{{ $rowSpan }}">{{ $row['sex'] }}</td>
                        @endif
                        <td class="roster-quarter">{{ $examRow['label'] }}</td>
                        @foreach($rosterSubjects as $subject)
                            @php $mark = $examRow['marks'][$subject->subject_id] ?? null; @endphp
                            <td class="{{ $rosterMarkClass($mark) }}">{{ $formatRosterMark($mark) }}</td>
                        @endforeach
                        <td>{{ $formatRosterMark($examRow['total'], 1) }}</td>
                        <td>{{ $formatRosterMark($examRow['average'], 2) }}</td>
                        <td class="{{ $examRow['rank'] ? 'roster-rank' : '' }}">{{ $examRow['rank'] }}</td>
                    </tr>
                @endforeach
                <tr class="{{ $groupClass }} roster-average-row">
                    <td class="roster-quarter">@lang('exam.average')</td>
                    @foreach($rosterSubjects as $subject)
                        @php $mark = $row['average_marks'][$subject->subject_id] ?? null; @endphp
                        <td>{{ $formatRosterMark($mark, 1) }}</td>
                    @endforeach
                    <td>{{ $formatRosterMark($row['total'], 1) }}</td>
                    <td>{{ $formatRosterMark($row['average'], 2) }}</td>
                    <td class="{{ $row['rank'] ? 'roster-rank' : '' }}">{{ $row['rank'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 7 + $subjectCount }}">@lang('common.no_data_found')</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
