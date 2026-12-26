<div class="marks-register-table-wrap">
    <table class="table school-table-style marks-register-table" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>@lang('student.roll_no')</th>
                <th>@lang('common.class_Sec')</th>
                <th>@lang('common.student')</th>
                @foreach ($assessment_columns as $column)
                    <th>
                        {{ $column['title'] }}
                        @if (!empty($column['same_mark']) && $column['exam_mark'] !== null)
                            ({{ $column['exam_mark'] }})
                        @endif
                    </th>
                @endforeach
                <th>@lang('exam.obtained_marks')</th>
                <th>@lang('reports.remarks')</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $record)
                @php $row = $mark_rows[$record->id]; @endphp
                <tr>
                    <td data-label="@lang('student.roll_no')">{{ $record->roll_no }}</td>
                    <td data-label="@lang('common.class_Sec')">{{ optional($record->class)->class_name }} ({{ optional($record->section)->section_name }})</td>
                    <td class="student-name" data-label="@lang('common.student')">{{ optional($record->studentDetail)->displayFullName() }}</td>
                    @foreach ($assessment_columns as $column)
                        @php $part = $row['parts'][$column['title']] ?? null; @endphp
                        <td data-label="{{ $column['title'] }}">
                            @if (!$part)
                                -
                            @elseif ($part['mark'] === null)
                                -
                            @else
                                {{ $part['mark'] }}@if (empty($column['same_mark']) && $part['exam_mark'] !== null) / {{ $part['exam_mark'] }} @endif
                            @endif
                        </td>
                    @endforeach
                    <td data-label="@lang('exam.obtained_marks')">{{ $row['total'] !== null ? $row['total'] : '-' }}</td>
                    <td data-label="@lang('reports.remarks')">{{ $row['remarks'] !== '' ? $row['remarks'] : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
