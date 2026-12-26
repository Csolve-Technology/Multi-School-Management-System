@extends('backEnd.master')
@section('title')
@lang('exam.result_view')
@endsection
@push('css')
    <style>
        table.dataTable thead th {
            padding-left: 25px !important;
        }
        table.dataTable tbody th, table.dataTable tbody td {
            padding: 20px 10px 20px 20px !important;
        }
        table.dataTable thead .sorting_asc:after,
        table.dataTable thead .sorting:after,
        table.dataTable thead .sorting_desc:after{
            top: 10px !important;
            left: 10px !important;
        }
        .online-exam-result-filters .primary_input,
        .online-exam-result-filters .primary_input_field {
            margin-bottom: 0;
        }
        .online-exam-result-filters .filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            min-height: 46px;
        }
        .online-exam-result-tabs .nav-link {
            cursor: pointer;
        }
        .violation-student-row {
            cursor: pointer;
        }
        .violation-student-row.is-open {
            background: #f7f8fc;
        }
        .violation-detail-row td {
            background: #fbfcff;
            padding-top: 0 !important;
        }
        .violation-expand-icon {
            display: inline-block;
            width: 18px;
            transition: transform 0.15s ease;
        }
        .violation-student-row.is-open .violation-expand-icon {
            transform: rotate(90deg);
        }
    </style>
@endpush
@section('mainContent')
<section class="sms-breadcrumb mb-20">
    <div class="container-fluid">
        <div class="row justify-content-between">
            <h1>@lang('exam.examinations') </h1>
            <div class="bc-pages">
                <a href="{{route('dashboard')}}">@lang('common.dashboard')</a>
                <a href="#">@lang('exam.examinations')</a>
                <a href="{{route('online-exam')}}">@lang('exam.online_exam')</a>
                <a href="{{route('online_exam_result', [$online_exam_question->id])}}">@lang('exam.result_view')</a>
            </div>
        </div>
    </div>
</section>

<section class="mt-20">
    <div class="container-fluid p-0">
        <div class="row mt-40">
            <div class="col-lg-6 col-md-6">
                <div class="main-title">
                    <h3 class="mb-0">@lang('exam.result_view')</h3>
                </div>
            </div>
        </div>
        @php
            $resultSections = [];
            foreach ($studentRecords as $sectionRecord) {
                $sectionId = moduleStatusCheck('University')
                    ? ($sectionRecord->un_section_id ?: $sectionRecord->section_id)
                    : $sectionRecord->section_id;
                if (!$sectionId || isset($resultSections[$sectionId])) {
                    continue;
                }
                $sectionLabel = moduleStatusCheck('University')
                    ? trim(optional($sectionRecord->unSemesterLabel)->name . ' (' . optional($sectionRecord->section)->section_name . ')')
                    : trim(optional($sectionRecord->class)->class_name . ' (' . optional($sectionRecord->section)->section_name . ')');
                $resultSections[$sectionId] = $sectionLabel;
            }
        @endphp
        <div class="row">
            <div class="col-lg-12">
                <ul class="nav nav-tabs tabs_scroll_nav online-exam-result-tabs mb-20" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" href="#onlineExamResultTab" role="tab" data-toggle="tab">@lang('exam.result_view')</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#onlineExamViolationTab" role="tab" data-toggle="tab">@lang('exam.exam_violation_log')</a>
                    </li>
                </ul>
                <div class="tab-content">
                <div role="tabpanel" class="tab-pane fade show active" id="onlineExamResultTab">
                <div class="white-box online-exam-result-filters mb-20">
                    <div class="main-title">
                        <h3 class="mb-15">@lang('exam.result_filters')</h3>
                    </div>
                    <div class="row">
                        <div class="col-lg-3 col-md-6 mb-20">
                            <label class="primary_input_label" for="result_section">@lang('common.section')</label>
                            <select class="primary_select form-control" id="result_section">
                                <option value="">@lang('common.all_sections')</option>
                                @foreach ($resultSections as $sectionId => $sectionLabel)
                                    <option value="{{ $sectionId }}">{{ $sectionLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-20">
                            <label class="primary_input_label" for="result_mark_filter">@lang('exam.marks')</label>
                            <select class="primary_select form-control" id="result_mark_filter">
                                <option value="">@lang('exam.all_marks')</option>
                                <option value="above">@lang('exam.marks_above')</option>
                                <option value="between">@lang('exam.marks_between')</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6 mb-20 result-mark-above d-none">
                            <div class="primary_input">
                                <label class="primary_input_label" for="result_mark_above">@lang('exam.mark_value')</label>
                                <input class="primary_input_field form-control" type="number" step="0.01" id="result_mark_above" placeholder="2">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-6 mb-20 result-mark-between d-none">
                            <div class="primary_input">
                                <label class="primary_input_label" for="result_mark_from">@lang('exam.mark_from')</label>
                                <input class="primary_input_field form-control" type="number" step="0.01" id="result_mark_from">
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-6 mb-20 result-mark-between d-none">
                            <div class="primary_input">
                                <label class="primary_input_label" for="result_mark_to">@lang('exam.mark_to')</label>
                                <input class="primary_input_field form-control" type="number" step="0.01" id="result_mark_to">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-20">
                            <label class="primary_input_label" for="result_sort">@lang('exam.sort_by')</label>
                            <select class="primary_select form-control" id="result_sort">
                                <option value="section">@lang('exam.section_order')</option>
                                <option value="marks_desc">@lang('exam.marks_high_to_low')</option>
                                <option value="marks_asc">@lang('exam.marks_low_to_high')</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-20">
                            <label class="primary_input_label d-none d-md-block">&nbsp;</label>
                            <div class="filter-actions">
                                <button type="button" class="primary-btn small fix-gr-bg" id="result_filter_apply">
                                    <span class="ti-search pr-2"></span>@lang('common.search')
                                </button>
                                <button type="button" class="primary-btn small tr-bg" id="result_filter_reset">@lang('exam.reset_filters')</button>
                            </div>
                        </div>
                    </div>
                    <p class="mb-0 text-muted">@lang('exam.marks_above_hint')</p>
                </div>
                <x-table>
                    <table id="onlineExamResultTable" class="table school-table-style" cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>@lang('student.admission_no')</th>
                                <th>@lang('student.student')</th>
                                <th>@lang('common.class_Sec')</th>
                                <th>@lang('exam.exam')</th>
                                <th>@lang('common.subject')</th>
                                <th>@lang('exam.marks')</th>
                                <th>@lang('reports.result')</th>
                            </tr>
                        </thead>
                        <tbody>
                                @forelse($studentRecords as $record)
                                @php
                                    $student = $record->studentDetail;
                                    $attempt = $exam_attempts[$record->student_id] ?? null;
                                    $present = in_array((int) $record->student_id, $present_students, true);
                                    $waiting = $present && $attempt && (int) $attempt->status === 1;
                                    $obtained = $attempt ? (float) $attempt->total_marks : 0;
                                    $markLabel = fmod($obtained, 1.0) === 0.0 ? (string) (int) $obtained : rtrim(rtrim(number_format($obtained, 2, '.', ''), '0'), '.');
                                    $totalLabel = fmod((float) $total_marks, 1.0) === 0.0 ? (string) (int) $total_marks : rtrim(rtrim(number_format((float) $total_marks, 2, '.', ''), '0'), '.');
                                    $resultPercent = $total_marks > 0 ? ($obtained * 100 / $total_marks) : 0;
                                    $sectionId = moduleStatusCheck('University')
                                        ? ($record->un_section_id ?: $record->section_id)
                                        : $record->section_id;
                                    $hasScore = $present && !$waiting;
                                @endphp
                                <tr data-section="{{ $sectionId }}" data-mark="{{ $hasScore ? $obtained : '' }}" data-list-order="{{ $loop->index }}">
                                    <td>{{ $student->admission_no }}</td>
                                    <td>{{ $student->full_name }}</td>
                                    <td>
                                        @if (moduleStatusCheck('University'))
                                            {{ optional($record->unSemesterLabel)->name }}
                                            ({{ optional($record->section)->section_name }})
                                        @else
                                            {{ optional($record->class)->class_name }}
                                            ({{ optional($record->section)->section_name }})
                                        @endif
                                    </td>
                                    <td>{{ $online_exam_question->title }}</td>
                                    <td>{{ optional($online_exam_question->subject)->subject_name }}</td>
                                    <td data-order="{{ $hasScore ? $obtained : -1 }}">
                                        @if (!$present)
                                            @lang('exam.absent')
                                        @elseif ($waiting)
                                            @lang('exam.marks_waiting_for')
                                        @else
                                            {{ $markLabel }}/{{ $totalLabel }}
                                        @endif
                                    </td>
                                    <td>
                                        @if (!$present)
                                            @lang('exam.absent')
                                        @elseif ($waiting)
                                            @lang('exam.marks_waiting_for')
                                        @elseif ($resultPercent >= $online_exam_question->percentage)
                                            @lang('exam.pass')
                                        @else
                                            @lang('exam.fail')
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-3">No data found</td>
                                    </tr>
                                @endforelse
                        </tbody>
                    </table>
                </x-table>
                </div>
                <div role="tabpanel" class="tab-pane fade" id="onlineExamViolationTab">
                    <div class="white-box">
                        <div class="table-responsive">
                            <table class="table school-table-style" id="onlineExamViolationTable" cellspacing="0" width="100%">
                                <thead>
                                    <tr>
                                        <th></th>
                                        <th>@lang('student.admission_no')</th>
                                        <th>@lang('student.student')</th>
                                        <th>@lang('common.class_Sec')</th>
                                        <th>@lang('exam.exam_violation_count')</th>
                                        <th>@lang('exam.exam_violation_warning')</th>
                                        <th>@lang('exam.exam_violation_last')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $hasViolations = false; @endphp
                                    @foreach ($studentRecords as $record)
                                        @php
                                            $studentViolations = $exam_violations[$record->student_id] ?? collect();
                                        @endphp
                                        @if ($studentViolations->isNotEmpty())
                                            @php
                                                $hasViolations = true;
                                                $detailId = 'violation-detail-' . $record->student_id;
                                                $lastViolation = $studentViolations->sortByDesc('created_at')->first();
                                            @endphp
                                            <tr class="violation-student-row" data-detail="{{ $detailId }}" aria-expanded="false" role="button" tabindex="0">
                                                <td><span class="violation-expand-icon ti-angle-right"></span></td>
                                                <td>{{ optional($record->studentDetail)->admission_no }}</td>
                                                <td>{{ optional($record->studentDetail)->full_name }}</td>
                                                <td>
                                                    @if (moduleStatusCheck('University'))
                                                        {{ optional($record->unSemesterLabel)->name }}
                                                        ({{ optional($record->section)->section_name }})
                                                    @else
                                                        {{ optional($record->class)->class_name }}
                                                        ({{ optional($record->section)->section_name }})
                                                    @endif
                                                </td>
                                                <td>{{ $studentViolations->count() }}</td>
                                                <td>{{ (int) $studentViolations->max('warning_number') }}</td>
                                                <td>{{ optional(optional($lastViolation)->created_at)->format('Y-m-d H:i:s') }}</td>
                                            </tr>
                                            <tr class="violation-detail-row d-none" id="{{ $detailId }}">
                                                <td colspan="7">
                                                    <table class="table mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>@lang('exam.exam_violation_time')</th>
                                                                <th>@lang('exam.exam_violation_event')</th>
                                                                <th>@lang('exam.exam_violation_warning')</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($studentViolations as $violation)
                                                                <tr>
                                                                    <td>{{ optional($violation->created_at)->format('Y-m-d H:i:s') }}</td>
                                                                    <td>@lang('exam.exam_event_' . $violation->event_type . '_short')</td>
                                                                    <td>{{ (int) $violation->warning_number }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    @if (!$hasViolations)
                                        <tr>
                                            <td colspan="7" class="text-center py-3">@lang('exam.exam_violation_none')</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </div>
</section>


@endsection
@include('backEnd.partials.data_table_js')
@push('script')
<script>
(function () {
    var tableId = 'onlineExamResultTable';

    function selectedNumber(selector) {
        var value = $(selector).val();
        if (value === null || value === undefined || String(value).trim() === '') {
            return null;
        }
        var number = parseFloat(value);
        return isNaN(number) ? null : number;
    }

    function refreshSelect(selector) {
        if ($.fn.niceSelect) {
            $(selector).niceSelect('update');
        }
    }

    function toggleMarkInputs() {
        var mode = $('#result_mark_filter').val();
        $('.result-mark-above').toggleClass('d-none', mode !== 'above');
        $('.result-mark-between').toggleClass('d-none', mode !== 'between');
    }

    function restoreSectionOrder(table) {
        var settings = table.settings()[0];
        var indexes = settings.aiDisplayMaster.slice();
        indexes.sort(function (left, right) {
            var leftRow = settings.aoData[left] && settings.aoData[left].nTr;
            var rightRow = settings.aoData[right] && settings.aoData[right].nTr;
            var leftOrder = leftRow ? parseInt(leftRow.getAttribute('data-list-order'), 10) : left;
            var rightOrder = rightRow ? parseInt(rightRow.getAttribute('data-list-order'), 10) : right;
            return leftOrder - rightOrder;
        });
        settings.aiDisplayMaster = indexes;
        table.order([]);
    }

    function applySort(table) {
        var sort = $('#result_sort').val();
        if (sort === 'marks_desc') {
            table.order([[5, 'desc']]);
        } else if (sort === 'marks_asc') {
            table.order([[5, 'asc']]);
        } else {
            restoreSectionOrder(table);
        }
    }

    $(function () {
        if (!$('#' + tableId).length || !$.fn.DataTable) {
            return;
        }

        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            if (!settings.nTable || settings.nTable.id !== tableId) {
                return true;
            }
            var row = settings.aoData[dataIndex] ? settings.aoData[dataIndex].nTr : null;
            if (!row) {
                return true;
            }
            var section = $('#result_section').val();
            if (section && String($(row).data('section')) !== String(section)) {
                return false;
            }
            var mode = $('#result_mark_filter').val();
            if (!mode) {
                return true;
            }
            var markValue = $(row).attr('data-mark');
            if (markValue === undefined || markValue === null || markValue === '') {
                return false;
            }
            var mark = parseFloat(markValue);
            if (mode === 'above') {
                var above = selectedNumber('#result_mark_above');
                return above === null ? true : mark > above;
            }
            if (mode === 'between') {
                var from = selectedNumber('#result_mark_from');
                var to = selectedNumber('#result_mark_to');
                if (from !== null && to !== null && from > to) {
                    var swap = from;
                    from = to;
                    to = swap;
                }
                if (from !== null && mark < from) {
                    return false;
                }
                if (to !== null && mark > to) {
                    return false;
                }
            }
            return true;
        });

        var table = $('#' + tableId).DataTable({
            bLengthChange: false,
            bDestroy: true,
            pageLength: 30,
            order: [],
            columnDefs: [
                { targets: 5, type: 'num' }
            ],
            language: {
                search: "<i class='ti-search'></i>",
                searchPlaceholder: window.jsLang ? window.jsLang('search') : 'Search',
                paginate: {
                    next: "<i class='ti-arrow-right'></i>",
                    previous: "<i class='ti-arrow-left'></i>"
                }
            },
            dom: 'Bfrtip',
            buttons: [
                { extend: 'copyHtml5', text: '<i class="fa fa-files-o"></i>', title: $('#logo_title').val() },
                { extend: 'excelHtml5', text: '<i class="fa fa-file-excel-o"></i>', title: $('#logo_title').val() },
                { extend: 'csvHtml5', text: '<i class="fa fa-file-text-o"></i>' },
                {
                    extend: 'pdfHtml5',
                    text: '<i class="fa fa-file-pdf-o"></i>',
                    title: $('#logo_title').val(),
                    orientation: 'landscape',
                    pageSize: 'A4'
                },
                { extend: 'print', text: '<i class="fa fa-print"></i>', title: $('#logo_title').val() },
                { extend: 'colvis', text: '<i class="fa fa-columns"></i>', postfixButtons: ['colvisRestore'] }
            ],
            responsive: false,
            scrollX: true
        });

        function redraw() {
            applySort(table);
            table.draw();
        }

        toggleMarkInputs();
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (event) {
            if ($(event.target).attr('href') === '#onlineExamResultTab') {
                table.columns.adjust();
            }
        });
        function toggleViolationRow(row) {
            var detail = $('#' + row.data('detail'));
            var open = detail.hasClass('d-none');
            detail.toggleClass('d-none', !open);
            row.toggleClass('is-open', open);
            row.attr('aria-expanded', open ? 'true' : 'false');
        }
        $(document).on('click', '.violation-student-row', function () {
            toggleViolationRow($(this));
        });
        $(document).on('keydown', '.violation-student-row', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggleViolationRow($(this));
            }
        });
        $('#result_filter_apply, #result_section, #result_mark_filter, #result_sort').on('change click', function (event) {
            if (event.type === 'click' && this.id !== 'result_filter_apply') {
                return;
            }
            if (this.id === 'result_mark_filter') {
                toggleMarkInputs();
            }
            redraw();
        });
        $('#result_mark_above, #result_mark_from, #result_mark_to').on('change', redraw);
        $('#result_filter_reset').on('click', function () {
            $('#result_section').val('');
            $('#result_mark_filter').val('');
            $('#result_sort').val('section');
            $('#result_mark_above, #result_mark_from, #result_mark_to').val('');
            refreshSelect('#result_section');
            refreshSelect('#result_mark_filter');
            refreshSelect('#result_sort');
            toggleMarkInputs();
            table.search('');
            redraw();
        });
        table.on('order.dt', function () {
            var order = table.order();
            if (!order.length) {
                return;
            }
            var column = order[0][0];
            var direction = order[0][1];
            var nextSort = 'section';
            if (column === 5 && direction === 'desc') {
                nextSort = 'marks_desc';
            } else if (column === 5 && direction === 'asc') {
                nextSort = 'marks_asc';
            }
            if ($('#result_sort').val() !== nextSort && column === 5) {
                $('#result_sort').val(nextSort);
                refreshSelect('#result_sort');
            }
        });
    });
})();
</script>
@endpush