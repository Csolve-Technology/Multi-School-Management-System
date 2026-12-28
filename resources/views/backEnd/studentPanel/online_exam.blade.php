@extends('backEnd.master')
@section('title')
@lang('exam.active_exams')
@endsection
@section('mainContent')
    @php
        $route = moduleStatusCheck('OnlineExam')==true ? 'om-take_online_exam' : 'take_online_exam' ;
    @endphp
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('exam.online_exam') </h1>
                <div class="bc-pages">
                    <a href="{{route('dashboard')}}">@lang('common.dashboard')</a>
                    <a href="#">@lang('exam.online_exam')</a>
                    <a href="{{route('student_online_exam')}}">@lang('exam.active_exams')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area up_admin_visitor">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-lg-12 student-details up_admin_visitor">
                    <div class="white-box">
                        <ul class="nav nav-tabs tabs_scroll_nav ml-0 mb-20" role="tablist">
                            @foreach($records as $key => $record) 
                                <li class="nav-item">
                                    <a class="nav-link @if($key== 0) active @endif " href="#tab{{$key}}" role="tab" data-toggle="tab">
                                        {{moduleStatusCheck('University') ? $record->unSemesterLabel->name : $record->class->class_name}} 
                                        ({{$record->section->section_name}}) 
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <!-- Tab panes -->
                        <div class="tab-content">
                            @foreach($records as $key => $record) 
                                <div role="tabpanel" class="tab-pane fade mt-60  @if($key== 0) active show @endif" id="tab{{$key}}">
                                    <x-table>
                                        <table id="table_id" class="table" cellspacing="0" width="100%">
                                            <thead>
                                            <tr>
                                                <th>@lang('exam.title')</th>
                                                @if(moduleStatusCheck('University'))
                                                    <th> @lang('university::un.semester_label') (@lang('common.section'))</th>
                                                @else
                                                    <th>@lang('common.class_Sec')</th>
                                                @endif
                                                <th>@lang('exam.subject')</th>
                                                <th>@lang('exam.exam_date')</th>
                                                <th>@lang('exam.duration')</th>
                                            
                                                <th>@lang('common.status')</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($record->OnlineExam  as $online_exam)
                                                @php
                                                    @$submitted_answer = $student->studentOnlineExam->where('online_exam_id',$online_exam->id)->first();
                                                @endphp
                                                    <tr>
                                                        <td data-order="{{ $online_exam->id }}">{{@$online_exam->title}}</td>
                                                        @if(moduleStatusCheck('University'))
                                                            <td>{{@$online_exam->unSemesterLabel->name.'  ('.@$online_exam->section->section_name.')'}}</td>
                                                        @else
                                                            <td>{{@$online_exam->class->class_name.'  ('.($online_exam->sectionNames() ?: @$online_exam->section->section_name).')'}}</td>
                                                        @endif
                                                        <td>{{@$online_exam->subject !=""?@$online_exam->subject->subject_name:""}}</td>
                                                        <td data-sort="{{strtotime(@$online_exam->date)}}">
                                                            {{@$online_exam->date != ""? dateConvert(@$online_exam->date):''}}
            
                                                            <br>
                                                            Time: {{date('h:i A', strtotime(@$online_exam->start_time)).' - '.date('h:i A', strtotime(@$online_exam->end_time))}}
                                                        </td>
                                                        @php
            
                                                            $totalDuration = $online_exam->end_time !='NULL' ? Carbon::parse($online_exam->end_time)->diffinminutes( Carbon::parse($online_exam->start_time) ) : 0;
            
                                                        @endphp
                                                        <td>
                                                            {{  $online_exam->end_time !='NULL' ? gmdate($totalDuration) : 'Unlimited'}}  @lang('exam.minutes')
                                                        </td>
                                                        {{-- <td>
                                                            {{ $online_exam->total_durations }} @lang('exam.minutes')
                                                        </td> --}}
            
                                                        <td>
                                                            @php
                                                                    $startTime = strtotime($online_exam->date . ' ' . $online_exam->start_time);
                                                                    $endTime = !empty($online_exam->end_date_time) ? strtotime($online_exam->end_date_time) : strtotime($online_exam->date . ' ' . $online_exam->end_time);
                                                                    $now = date('h:i:s');
                                                                    $now =  strtotime("now");
                                                                    // dump($submitted_answer);
                                                                @endphp
                                                            @if( !empty( $submitted_answer))
                                                                @if(@$submitted_answer->status == 1)
                                                                        @if($submitted_answer->student_done==1)
                                                                            <span class="btn primary-btn small  fix-gr-bg"
                                                                            style="background:green">@lang('exam.already_submitted')</span>
                                                                        @elseif($startTime <= $now && $now <= $endTime)
                                                                            <a class="btn primary-btn small fix-gr-bg take-online-exam-btn"
                                                                                style="background:green"
                                                                                href="javascript:void(0)"
                                                                                data-exam-id="{{ $online_exam->id }}"
                                                                                data-exam-title="{{ $online_exam->title }}"
                                                                                data-has-code="{{ !empty($online_exam->exam_code) ? 1 : 0 }}"
                                                                                data-take-url="{{ route($route, [$online_exam->id]) }}">@lang('exam.take_exam')</a>
                                                                        
                                                                        @elseif($startTime >= $now && $now <= $endTime)
                                                                            <span class="btn primary-btn small  fix-gr-bg"
                                                                                style="background:blue">Waiting</span>
                                                                        @elseif($now >= $endTime)
                                                                            <span class="btn primary-btn small  fix-gr-bg"
                                                                                style="background:#dc3545">Closed</span>
                                                                        
                                                                        
                                                                        @else
                                                                            
                                                                            <span class="btn primary-btn small  fix-gr-bg"
                                                                                style="background:green">@lang('exam.already_submitted')</span>
                                                                        @endif
                                                                @endif
                                                            @else
                                                                @if($startTime <= $now && $now <= $endTime)
                                                                    <a class="btn primary-btn small fix-gr-bg take-online-exam-btn"
                                                                    style="background:green;"
                                                                    href="javascript:void(0)"
                                                                    data-exam-id="{{ $online_exam->id }}"
                                                                    data-exam-title="{{ $online_exam->title }}"
                                                                    data-has-code="{{ !empty($online_exam->exam_code) ? 1 : 0 }}"
                                                                    data-take-url="{{ route($route, [$online_exam->id]) }}">@lang('exam.take_exam')</a>
                                                                @elseif($startTime >= $now && $now <= $endTime)
                                                                    <span class="btn primary-btn small  fix-gr-bg"
                                                                        style="background:blue">@lang('common.waiting')</span>
                                                                @elseif($now >= $endTime)
                                                                    <span class="btn primary-btn small  fix-gr-bg"
                                                                        style="background:#dc3545">@lang('common.closed')</span>
                                                                @endif
                                                            @endif
                                                        </td>
                                                    </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </x-table>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade admin-query" id="deleteOnlineExam">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('common.delete_item')</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>

                <div class="modal-body">
                    <div class="text-center">
                        <h4>@lang('common.are_you_sure_to_delete')</h4>
                    </div>

                    <div class="mt-40 d-flex justify-content-between">
                        <button type="button" class="primary-btn tr-bg"
                                data-dismiss="modal">@lang('common.cancel')</button>
                        {{ Form::open(['route' => 'online-exam-delete', 'method' => 'POST', 'enctype' => 'multipart/form-data']) }}
                        <input type="hidden" name="id" id="online_exam_id">
                        <button class="primary-btn fix-gr-bg" type="submit">@lang('common.delete')</button>
                        {{ Form::close() }}
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="modal fade admin-query" id="studentExamCodeModal">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('exam.enter_exam_code')</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="mb-2"><strong id="student_exam_code_title"></strong></p>
                    <p class="text-muted mb-3">@lang('exam.enter_exam_code_hint')</p>
                    <div class="primary_input mb-2">
                        <label class="primary_input_label" for="student_exam_code_input">@lang('exam.exam_code') <span class="text-danger">*</span></label>
                        <input type="text"
                               id="student_exam_code_input"
                               class="primary_input_field text-uppercase"
                               maxlength="6"
                               autocomplete="off"
                               placeholder="XXXXXX">
                        <span class="text-danger" id="student_exam_code_error"></span>
                    </div>
                    <input type="hidden" id="student_exam_code_exam_id" value="">
                    <input type="hidden" id="student_exam_code_take_url" value="">
                    <div class="mt-40 d-flex justify-content-between">
                        <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.cancel')</button>
                        <button type="button" class="primary-btn fix-gr-bg" id="verifyExamCodeBtn">@lang('exam.verify_and_start')</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@include('backEnd.partials.data_table_js')
@push('script')
<script>
$(function () {
    $('#table_id, .school-table-data').each(function () {
        if ($.fn.DataTable.isDataTable(this)) {
            $(this).DataTable().order([0, 'desc']).draw();
        }
    });
});

    $(document).on('click', '.take-online-exam-btn', function (e) {
        e.preventDefault();
        var hasCode = String($(this).data('has-code')) === '1';
        var takeUrl = $(this).data('take-url');
        var examId = $(this).data('exam-id');
        var title = $(this).data('exam-title') || '';

        if (!hasCode) {
            window.location.href = takeUrl;
            return;
        }

        $('#student_exam_code_title').text(title);
        $('#student_exam_code_exam_id').val(examId);
        $('#student_exam_code_take_url').val(takeUrl);
        $('#student_exam_code_input').val('');
        $('#student_exam_code_error').text('');
        $('#studentExamCodeModal').modal('show');
        setTimeout(function () { $('#student_exam_code_input').focus(); }, 300);
    });

    function submitStudentExamCode() {
        var examId = $('#student_exam_code_exam_id').val();
        var code = ($('#student_exam_code_input').val() || '').trim();
        var $btn = $('#verifyExamCodeBtn');
        var $error = $('#student_exam_code_error');

        $error.text('');
        if (!code || code.length < 4) {
            $error.text("@lang('exam.exam_code_required')");
            return;
        }

        $btn.prop('disabled', true).addClass('disabled');

        $.ajax({
            url: "{{ route('student_online_exam_verify_code') }}",
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                online_exam_id: examId,
                exam_code: code
            },
            success: function (res) {
                if (res.success && res.redirect) {
                    toastr.success(res.message || "@lang('exam.exam_code_verified')");
                    window.location.href = res.redirect;
                } else {
                    $error.text(res.message || "@lang('exam.invalid_exam_code')");
                }
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : "@lang('exam.invalid_exam_code')";
                $error.text(msg);
            },
            complete: function () {
                $btn.prop('disabled', false).removeClass('disabled');
            }
        });
    }

    $('#verifyExamCodeBtn').on('click', submitStudentExamCode);
    $('#student_exam_code_input').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            submitStudentExamCode();
        }
    });
</script>
@endpush