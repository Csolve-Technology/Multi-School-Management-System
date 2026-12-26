<div class="marks-register-table-wrap">
    <table class="table school-table-style add-marks-register-table marks-register-table" cellspacing="0" width="100%">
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
                <th>@lang('common.teacher') @lang('reports.remarks')</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $record)
                @php $row = $mark_rows[$record->id]; @endphp
                <tr>
                    <td data-label="@lang('student.roll_no')">
                        <input type="hidden" name="markStore[{{ $record->id }}][student]" value="{{ $record->student_id }}">
                        <input type="hidden" name="markStore[{{ $record->id }}][section]" value="{{ $record->section_id }}">
                        {{ $record->roll_no }}
                    </td>
                    <td data-label="@lang('common.class_Sec')">{{ optional($record->class)->class_name }} ({{ optional($record->section)->section_name }})</td>
                    <td class="student-name" data-label="@lang('common.student')">{{ optional($record->studentDetail)->displayFullName() }}</td>
                    @foreach ($assessment_columns as $column)
                        @php $part = $row['parts'][$column['title']] ?? null; @endphp
                        <td data-label="{{ $column['title'] }}">
                            @if ($part)
                                <input type="hidden" name="markStore[{{ $record->id }}][exam_Sids][]" value="{{ $part['setup_id'] }}">
                                <input oninput="numberCheckWithDot(this); updateMarksRowTotal(this)"
                                    class="primary_input_field marks_input"
                                    type="number"
                                    step="any"
                                    min="0"
                                    @if ($part['exam_mark'] !== null) max="{{ $part['exam_mark'] }}" @endif
                                    name="markStore[{{ $record->id }}][marks][{{ $part['setup_id'] }}]"
                                    value="{{ $part['mark'] !== null && $part['mark'] !== '' ? $part['mark'] : 0 }}"
                                    {{ empty($row['present']) ? 'readonly' : '' }}>
                                @if (empty($column['same_mark']) && $part['exam_mark'] !== null)
                                    <span class="marks-part-max">/ {{ $part['exam_mark'] }}</span>
                                @endif
                            @else
                                <span>-</span>
                            @endif
                        </td>
                    @endforeach
                    <td data-label="@lang('exam.obtained_marks')" class="marks-row-total">{{ $row['total'] !== null ? $row['total'] : '-' }}</td>
                    <td data-label="@lang('reports.remarks')">
                        <input class="primary_input_field" type="text"
                            name="markStore[{{ $record->id }}][teacher_remarks]"
                            value="{{ $row['remarks'] }}"
                            {{ empty($row['present']) ? 'readonly' : '' }}>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@if (userPermission('marks_register_create'))
    <div class="marks-save-bar text-center">
        <button type="submit" class="primary-btn fix-gr-bg submit">
            <span class="ti-check"></span>
            @lang('exam.save_marks')
        </button>
    </div>
@endif
