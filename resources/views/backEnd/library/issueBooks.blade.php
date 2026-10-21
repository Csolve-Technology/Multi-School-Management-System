@extends('backEnd.master')
@section('title')
    @lang('library.issue_books')
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('library.library_book_issue')</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    <a href="#">@lang('library.library')</a>
                    <a href="{{ route('member-list') }}">@lang('library.member_list')</a>
                    <a href="#">@lang('library.issue_books')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="mb-40 student-details">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-lg-3">
                    <!-- Start Student Meta Information -->
                    <div class="main-title">
                        <h3 class="mb-20">@lang('library.issue_books')</h3>
                    </div>
                    <div class="student-meta-box mt-30">
                        <div class="student-meta-top"></div>
                    
                        @if (@$memberDetails->member_type == 2)
                            <img class="student-meta-img img-100"
                                src="{{ file_exists(@$memberDetails->studentDetails->student_photo) ? asset($memberDetails->studentDetails->student_photo) : asset('public/uploads/staff/demo/staff.jpg') }}"
                                alt="">
                        @elseif(@$memberDetails->member_type == 3)
                            <img class="student-meta-img img-100"
                                src="{{ file_exists(@$staffDetails->guardians_photo) ? asset($staffDetails->guardians_photo) : asset('public/uploads/staff/demo/staff.jpg') }}"
                                alt="">
                        @else
                            <img class="student-meta-img img-100"
                                src="{{ file_exists(@$memberDetails->staffDetails->staff_photo) ? asset($memberDetails->staffDetails->staff_photo) : asset('public/uploads/staff/demo/staff.jpg') }}"
                                alt="">
                        @endif
                        <div class="white-box">
                            <div class="single-meta mt-50">
                                <div class="d-flex justify-content-between">
                                    @if ($memberDetails->member_type == 3)
                                        <div class="name">
                                            @lang('library.parent_name')
                                        </div>
                                    @elseif($memberDetails->member_type == 2)
                                        <div class="name">
                                            @lang('common.student_name')
                                        </div>
                                    @else
                                        <div class="name">
                                            @lang('library.staff_name')
                                        </div>
                                    @endif

                                    <div class="value">
                                        @if (isset($getMemberDetails))
                                            @if ($memberDetails->member_type == 3)
                                                {{ $getMemberDetails->guardians_name }}
                                            @elseif($memberDetails->member_type == 2)
                                                {{ $getMemberDetails->first_name . ' ' . $getMemberDetails->last_name }}
                                                @else 
                                                {{ $getMemberDetails->full_name}}
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('library.member_id')
                                    </div>
                                    <div class="value">
                                        @if (isset($memberDetails))
                                            {{ $memberDetails->member_ud_id }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('library.member_type')
                                    </div>
                                    <div class="value">
                                        @if (isset($memberDetails))
                                            {{ $memberDetails->memberTypes->name }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('common.mobile')
                                    </div>
                                    <div class="value">
                                        @if (isset($getMemberDetails))
                                            @if ($memberDetails->member_type == 3)
                                                {{ $getMemberDetails->guardians_mobile }}
                                            @else
                                                {{ $getMemberDetails->mobile }}
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- End Student Meta Information -->
                    @if (userPermission('issue-books'))
                        <div class="row mt-30">
                            <div class="col-lg-12">
                                <div class="main-title">
                                    <h3 class="mb-30">
                                        @lang('library.issue_book')
                                    </h3>
                                </div>
                                @if (isset($editData))
                                    {{ Form::open(['class' => 'form-horizontal', 'files' => true, 'route' => ['book-category-list-update', $editData->id], 'method' => 'PUT', 'enctype' => 'multipart/form-data']) }}
                                @else
                                    {{ Form::open([
                                        'class' => 'form-horizontal',
                                        'files' => true,
                                        'route' => 'save-issue-book-data',
                                        'method' => 'POST',
                                        'enctype' => 'multipart/form-data',
                                    ]) }}
                                @endif
                                <div class="white-box">
                                    <div class="add-visitor">
                                        <div class="row">
                                            <div class="col-lg-12 mb-20">

                                                <div class="primary_input">
                                                    <select
                                                        class="primary_select  form-control{{ $errors->has('book_id') ? ' is-invalid' : '' }}"
                                                        name="book_id" id="classSelectStudent">
                                                        <option data-display="@lang('library.select_book') *" value="">
                                                            @lang('library.select_book')</option>
                                                        @foreach ($books as $key => $value)
                                                            <option value="{{ $value->id }}">{{ $value->book_title }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    @if ($errors->has('book_id'))
                                                        <span class="text-danger invalid-select" role="alert">
                                                            {{ $errors->first('book_id') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="col-lg-12 mb-20">
                                                <div class="primary_input">
                                                    <label class="primary_input_label" for="">@lang('library.return_date') <span class="text-danger"> *</span></label>
                                                    <div class="primary_datepicker_input">
                                                        <div class="no-gutters input-right-icon">
                                                            <div class="col">
                                                                <div class="">
                                                                    <input class="primary_input_field  primary_input_field date form-control form-control{{ $errors->has('due_date') ? ' is-invalid' : '' }}" id="due_date" type="text" name="due_date" value="{{isset($invoiceInfo)? date('m/d/Y', strtotime($invoiceInfo->due_date)) : date('m/d/Y')}}">
                                                                </div>
                                                            </div>
                                                            <button class="btn-date" data-id="#due_date" type="button">
                                                                <label for="due_date">
                                                                    <i class="ti-calendar" id="due_date"></i>
                                                                </label>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    @if ($errors->has('due_date'))
                                                    <span class="text-danger invalid-select" role="alert">
                                                        {{ $errors->first('due_date') }}
                                                    </span>
                                                    @endif
                                                </div>
                                            </div>
                                            <input type="hidden" name="member_id"
                                                value="{{ @$memberDetails->student_staff_id }}">
                                            <input type="hidden" name="url" id="url"
                                                value="{{ URL::to('/') }}">
                                        </div>
                                        <div class="row mt-40">
                                            <div class="col-lg-12 text-center">
                                                <button class="primary-btn fix-gr-bg">
                                                    <span class="ti-check"></span>
                                                    @lang('library.issue_book')
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{ Form::close() }}
                            </div>
                        </div>
                    @endif

                    {{-- Bulk actions live in the left panel so they never overlap the table search --}}
                    <div class="row mt-30">
                        <div class="col-lg-12">
                            <div class="white-box">
                                <div class="main-title mb-15">
                                    <h3 class="mb-0">@lang('common.actions')</h3>
                                </div>
                                <div class="d-flex flex-column" style="gap: 10px;">
                                    @if (userPermission('issue-books'))
                                        <button type="button" class="primary-btn fix-gr-bg w-100"
                                            data-toggle="modal" data-target="#bulkIssueBooksModal">
                                            <span class="ti-plus pr-1"></span>
                                            @lang('library.issue_books_bulk')
                                        </button>
                                    @endif
                                    @if (userPermission('return-book-view') && isset($activeIssuedBooks) && count($activeIssuedBooks) > 0)
                                        <button type="button" class="primary-btn fix-gr-bg w-100"
                                            data-toggle="modal" data-target="#bulkReturnBooksModal">
                                            <span class="ti-back-left pr-1"></span>
                                            @lang('library.return_books_bulk')
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-9">
                    <div class="row">
                        <div class="col-lg-12 no-gutters">
                            <div class="main-title">
                                <h3 class="mb-15">@lang('library.issued_book')</h3>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-12">
                            <x-table>
                                <table id="table_id" class="table" cellspacing="0" width="100%">
                                    <thead>
                                        <tr>
                                            <th width="15%">@lang('library.book_title')</th>
                                            <th width="15%">@lang('library.book_number')</th>
                                            <th width="15%">@lang('library.issue_date')</th>
                                            <th width="15%">@lang('library.return_date')</th>
                                            <th width="15%">@lang('common.status')</th>
                                            <th width="15%">@lang('common.action')</th>
                                        </tr>
                                    </thead>
    
                                    <tbody>
                                        @if (isset($totalIssuedBooks))
                                            @foreach ($totalIssuedBooks as $value)
                                                <tr>
                                                    <td>{{ @$value->books->book_title }}</td>
                                                    <td>{{ @$value->books->book_number }}</td>
                                                    <td data-sort="{{ strtotime($value->given_date) }}">
                                                        {{ $value->given_date != '' ? dateConvert($value->given_date) : '' }}
    
                                                    </td>
                                                    <td data-sort="{{ strtotime($value->due_date) }}">
                                                        {{ $value->due_date != '' ? dateConvert($value->due_date) : '' }}
                                                    </td>
                                                    <td>
                                                        @php
                                                            $now = new DateTime($value->given_date);
                                                            $end = new DateTime($value->due_date);
                                                        @endphp
                                                        @if ($value->issue_status == 'I')
                                                            @if ($end < $now)
                                                                <button
                                                                    class="primary-btn small bg-danger text-white border-0">@lang('library.expired')</button>
                                                            @else
                                                                <button
                                                                    class="primary-btn small bg-success text-white border-0">@lang('library.issued')</button>
                                                            @endif
                                                        @else
                                                            <button
                                                                class="primary-btn small bg-success text-white border-0">@lang('library.returned')</button>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="dropdown">
                                                            @if ($value->issue_status == 'I')
                                                                @if (userPermission('return-book-view'))
                                                                    <a title="{{ __('library.return_Book') }}"
                                                                        data-modal-size="modal-md"
                                                                        href="{{ route('return-book-view', $value->id) }}"
                                                                        class="modalLink primary-btn fix-gr-bg line_height_1 p-2">@lang('library.return')</a>
                                                                @endif
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </x-table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Bulk Issue Modal --}}
    <div class="modal fade admin-query" id="bulkIssueBooksModal">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('library.issue_books_bulk')</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                {{ Form::open(['route' => 'bulk-save-issue-book-data', 'method' => 'POST', 'id' => 'bulkIssueBooksForm']) }}
                <div class="modal-body">
                    <input type="hidden" name="member_id" value="{{ @$memberDetails->student_staff_id }}">
                    <div class="row">
                        <div class="col-lg-6 mb-20">
                            <label class="primary_input_label" for="">@lang('library.select_category') <span class="text-danger">*</span></label>
                            <select class="primary_select form-control" id="bulk_issue_category_id" name="category_id">
                                <option data-display="@lang('library.select_category') *" value="">@lang('library.select_category') *</option>
                                @foreach ($bookCategories ?? [] as $category)
                                    <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label" for="">@lang('library.return_date') <span class="text-danger">*</span></label>
                                <div class="primary_datepicker_input">
                                    <div class="no-gutters input-right-icon">
                                        <div class="col">
                                            <input class="primary_input_field primary_input_field date form-control"
                                                id="bulk_due_date" type="text" name="due_date"
                                                value="{{ date('m/d/Y') }}" required>
                                        </div>
                                        <button class="btn-date" data-id="#bulk_due_date" type="button">
                                            <label for="bulk_due_date">
                                                <i class="ti-calendar"></i>
                                            </label>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-15">
                        <h5 class="mb-0">@lang('library.select_books_to_issue')</h5>
                        <label class="mb-0">
                            <input type="checkbox" id="bulk_issue_select_all"> @lang('library.select_all')
                        </label>
                    </div>

                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table" id="bulkIssueBooksTable">
                            <thead>
                                <tr>
                                    <th width="8%">#</th>
                                    <th>@lang('library.book_title')</th>
                                    <th>@lang('library.book_number')</th>
                                    <th>@lang('library.available_qty')</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="bulk-issue-empty">
                                    <td colspan="4" class="text-center">@lang('library.select_category')</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-10" id="bulk_issue_loader" style="display:none;">
                        <img src="{{ asset('public/backEnd/img/demo_wait.gif') }}" alt="loader" style="width:28px;height:28px;">
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.cancel')</button>
                    <button type="submit" class="primary-btn fix-gr-bg" id="bulkIssueSubmitBtn" disabled>
                        <span class="ti-check"></span> @lang('library.issue_selected_books')
                    </button>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>

    {{-- Bulk Return Modal --}}
    <div class="modal fade admin-query" id="bulkReturnBooksModal">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('library.return_books_bulk')</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                {{ Form::open(['route' => 'bulk-return-books', 'method' => 'POST', 'id' => 'bulkReturnBooksForm']) }}
                <div class="modal-body">
                    <input type="hidden" name="member_id" value="{{ @$memberDetails->student_staff_id }}">
                    <div class="d-flex justify-content-between align-items-center mb-15">
                        <h5 class="mb-0">@lang('library.select_books_to_return')</h5>
                        @if (isset($activeIssuedBooks) && count($activeIssuedBooks) > 0)
                            <label class="mb-0">
                                <input type="checkbox" id="bulk_return_select_all"> @lang('library.select_all')
                            </label>
                        @endif
                    </div>
                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th width="8%">#</th>
                                    <th>@lang('library.book_title')</th>
                                    <th>@lang('library.book_number')</th>
                                    <th>@lang('library.issue_date')</th>
                                    <th>@lang('library.return_date')</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($activeIssuedBooks ?? [] as $issued)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="bulk-return-book-check"
                                                name="issue_ids[]" value="{{ $issued->id }}">
                                        </td>
                                        <td>{{ @$issued->books->book_title }}</td>
                                        <td>{{ @$issued->books->book_number }}</td>
                                        <td>{{ $issued->given_date != '' ? dateConvert($issued->given_date) : '' }}</td>
                                        <td>{{ $issued->due_date != '' ? dateConvert($issued->due_date) : '' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">@lang('library.no_issued_books_to_return')</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.cancel')</button>
                    <button type="submit" class="primary-btn fix-gr-bg" id="bulkReturnSubmitBtn" disabled>
                        <span class="ti-check"></span> @lang('library.return_selected_books')
                    </button>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
@endsection
@include('backEnd.partials.data_table_js')
@include('backEnd.partials.date_picker_css_js')

@push('script')
<script>
    (function () {
        var url = $('#url').val() || '{{ URL::to('/') }}';
        var memberId = '{{ @$memberDetails->student_staff_id }}';
        var emptyIssueHtml = '<tr class="bulk-issue-empty"><td colspan="4" class="text-center">@lang('library.select_category')</td></tr>';
        var noBooksHtml = '<tr class="bulk-issue-empty"><td colspan="4" class="text-center">@lang('library.no_books_in_category')</td></tr>';

        function toggleIssueSubmit() {
            var checked = $('#bulkIssueBooksTable .bulk-issue-book-check:checked').length;
            $('#bulkIssueSubmitBtn').prop('disabled', checked === 0);
            var total = $('#bulkIssueBooksTable .bulk-issue-book-check').length;
            $('#bulk_issue_select_all').prop('checked', total > 0 && checked === total);
        }

        function toggleReturnSubmit() {
            var checked = $('.bulk-return-book-check:checked').length;
            $('#bulkReturnSubmitBtn').prop('disabled', checked === 0);
            var total = $('.bulk-return-book-check').length;
            $('#bulk_return_select_all').prop('checked', total > 0 && checked === total);
        }

        $(document).on('change', '#bulk_issue_category_id', function () {
            var categoryId = $(this).val();
            var $tbody = $('#bulkIssueBooksTable tbody');
            $('#bulk_issue_select_all').prop('checked', false);
            $('#bulkIssueSubmitBtn').prop('disabled', true);

            if (!categoryId) {
                $tbody.html(emptyIssueHtml);
                return;
            }

            $('#bulk_issue_loader').show();
            $tbody.html('');

            $.ajax({
                type: 'GET',
                dataType: 'json',
                url: url + '/ajax-books-by-category',
                data: {
                    category_id: categoryId,
                    member_id: memberId
                },
                success: function (res) {
                    var books = res.books || [];
                    if (!books.length) {
                        $tbody.html(noBooksHtml);
                        return;
                    }

                    var rows = '';
                    books.forEach(function (book) {
                        rows += '<tr>' +
                            '<td><input type="checkbox" class="bulk-issue-book-check" name="book_ids[]" value="' + book.id + '"></td>' +
                            '<td>' + (book.book_title || '') + '</td>' +
                            '<td>' + (book.book_number || '') + '</td>' +
                            '<td>' + (book.quantity || 0) + '</td>' +
                            '</tr>';
                    });
                    $tbody.html(rows);
                },
                error: function () {
                    $tbody.html(noBooksHtml);
                },
                complete: function () {
                    $('#bulk_issue_loader').hide();
                    toggleIssueSubmit();
                }
            });
        });

        $(document).on('change', '#bulk_issue_select_all', function () {
            $('#bulkIssueBooksTable .bulk-issue-book-check').prop('checked', $(this).is(':checked'));
            toggleIssueSubmit();
        });

        $(document).on('change', '.bulk-issue-book-check', toggleIssueSubmit);

        $(document).on('change', '#bulk_return_select_all', function () {
            $('.bulk-return-book-check').prop('checked', $(this).is(':checked'));
            toggleReturnSubmit();
        });

        $(document).on('change', '.bulk-return-book-check', toggleReturnSubmit);

        $('#bulkIssueBooksForm').on('submit', function (e) {
            if ($('#bulkIssueBooksTable .bulk-issue-book-check:checked').length === 0) {
                e.preventDefault();
                toastr.error('@lang('library.select_books_to_issue')');
                return false;
            }
        });

        $('#bulkReturnBooksForm').on('submit', function (e) {
            if ($('.bulk-return-book-check:checked').length === 0) {
                e.preventDefault();
                toastr.error('@lang('library.select_books_to_return')');
                return false;
            }
        });

        // Re-init niceSelect + datepicker when bulk issue modal opens
        $('#bulkIssueBooksModal').on('shown.bs.modal', function () {
            if ($.fn.niceSelect) {
                $('#bulk_issue_category_id').niceSelect('update');
            }
            if ($.fn.datepicker) {
                $('#bulk_due_date').datepicker({
                    autoclose: true,
                    format: 'mm/dd/yyyy'
                });
            }
        });
    })();
</script>
@endpush
