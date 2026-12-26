@extends('backEnd.master')
@section('title')
@lang('exam.online_exam')
@endsection
@section('mainContent')
<section class="sms-breadcrumb mb-20">
    <div class="container-fluid">
        <div class="row justify-content-between">
            <h1>@lang('exam.examinations')</h1>
            <div class="bc-pages">
                <a href="{{route('dashboard')}}">@lang('common.dashboard')</a>
                <a href="#">@lang('exam.examinations')</a>
                <a href="{{route('online-exam')}}">@lang('exam.online_exam')</a>
                <a href="{{route("manage_online_exam_question", [$online_exam->id])}}">@lang('exam.online_exam_question')</a>
            </div>
        </div>
    </div>
</section>
<section class="admin-visitor-area up_admin_visitor">
    <div class="container-fluid p-0">
        <div class="row">
            <div class="col-lg-6 mb-30">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="main-title m-0">
                            <h3 class="mb-30"> @lang('exam.exam_details')</h3>
                        </div>
                    </div>
                </div>
                <div class="row student-details mt-0">
                    <div class="col-lg-12">
                        <div class="student-meta-box">
                            <div class=" staff-meta-top"></div>
                            <div class="white-box">
                                <div class="row">
                                    <div class="col-lg-6 col-md-6">
                                        <div class="single-meta mt-20">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('exam.title')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        {{$online_exam->title}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('common.class')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        {{@$online_exam->class!=""?@$online_exam->class->class_name:""}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('common.section')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        {{ $online_exam->sectionNames() ?: optional($online_exam->section)->section_name }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('exam.subject')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        {{@$online_exam->subject!=""?@$online_exam->subject->subject_name:""}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6">
                                        <div class="single-meta mt-20">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('common.date')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">          
                                                    {{@@$online_exam->date != ""? dateConvert(@@$online_exam->date):''}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('exam.time')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        {{@@$online_exam->start_time.' - '.@@$online_exam->end_time}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('exam.passing_percentage')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        {{@$online_exam->percentage}}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('exam.exam_security')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        @if ($online_exam->securityEnabled())
                                                            @lang('exam.security_monitoring_on')
                                                            —
                                                            {{ __('exam.security_warnings_limit', [
                                                                'count' => $online_exam->securityMaxViolations(),
                                                                'action' => $online_exam->securityViolationAction() === 'lock'
                                                                    ? __('exam.security_action_lock_short')
                                                                    : __('exam.security_action_submit_short'),
                                                            ]) }}
                                                        @else
                                                            @lang('exam.security_monitoring_off')
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('exam.exam_share_link')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        <button type="button" class="primary-btn small fix-gr-bg copy-online-exam-link-btn"
                                                                data-link="{{ $online_exam->shareUrl() }}">
                                                            @lang('exam.exam_share_link_copy')
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="single-meta">
                                            <div class="row">
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="value text-left">
                                                        @lang('exam.shuffle_enabled')
                                                    </div>
                                                </div>
                                                <div class="col-lg-6 col-md-6">
                                                    <div class="name">
                                                        @if ($online_exam->shuffleEnabled())
                                                            {{ __('exam.shuffle_times_value', ['count' => $online_exam->shuffleTimes()]) }}
                                                        @else
                                                            @lang('exam.shuffle_off')
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @php
                                $is_set_online_exam_questions = DB::table('sm_online_exam_question_assigns')
                                    ->where('online_exam_id', $online_exam->id)
                                    ->first();
                                @endphp
                                @if (!empty($is_set_online_exam_questions) && (int) $online_exam->status === 0)
                                    @if (userPermission('manage_online_exam_question'))
                                        <div class="row mt-30">
                                            <div class="col-lg-12 text-right">
                                                <a href="javascript:void(0)"
                                                   class="primary-btn small fix-gr-bg publish-online-exam-btn"
                                                   data-id="{{ $online_exam->id }}"
                                                   data-url="{{ route('online_exam_publish', $online_exam->id) }}">
                                                    @lang('exam.published_now')
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                @elseif ((int) $online_exam->status === 1)
                                    <div class="row mt-30">
                                        <div class="col-lg-12 text-right">
                                            <a href="javascript:void(0)"
                                               class="primary-btn small fix-gr-bg view-online-exam-code-btn"
                                               data-id="{{ $online_exam->id }}"
                                               data-url="{{ route('online_exam_code', $online_exam->id) }}">
                                                @lang('exam.view_exam_code')
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-30">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="main-title m-0">
                            <h3 class="mb-30">Upload questions (CSV or Excel)</h3>
                        </div>
                    </div>
                </div>
                <div class="white-box">
                    <div class="row align-items-center mb-20">
                        <div class="col-lg-12 text-right">
                            <a href="{{ route('online_exam_question_template') }}" class="primary-btn small tr-bg">Download template</a>
                        </div>
                    </div>
                    @if ((int) $online_exam->status !== 1)
                        @if ($groups->isEmpty())
                            <p class="text-danger mb-0">No exam groups found. Add a question group before importing questions.</p>
                        @else
                        <form action="{{ route('manage_online_exam_question_import', $online_exam->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="primary_input mb-25">
                                <label class="primary_input_label" for="group">Exam Group <span class="text-danger">*</span></label>
                                <select class="primary_select form-control{{ $errors->has('group') ? ' is-invalid' : '' }}" name="group" id="group" required>
                                    <option data-display="@lang('exam.select_group')" value="">@lang('exam.select_group')</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}" {{ (string) old('group') === (string) $group->id ? 'selected' : '' }}>{{ $group->title }}</option>
                                    @endforeach
                                </select>
                                @if ($errors->has('group'))
                                    <span class="text-danger d-block">{{ $errors->first('group') }}</span>
                                @endif
                            </div>
                            <div class="primary_input mb-20">
                                <label class="primary_input_label" for="question_file">Upload questions (CSV or Excel)</label>
                                <input class="primary_input_field form-control" type="file" name="question_file" id="question_file" accept=".csv,.xls,.xlsx" required>
                                <small class="text-muted d-block mt-10">Use Question_Type, Question_Text, Option_A to Option_D, Correct_Answer, and Marks. Types: MCQ, TRUE_FALSE, SHORT_ANSWER, ESSAY.</small>
                                @if ($errors->has('question_file'))
                                    <span class="text-danger d-block">{{ $errors->first('question_file') }}</span>
                                @endif
                            </div>
                            <div class="text-right">
                                <button class="primary-btn fix-gr-bg" type="submit">Import questions</button>
                            </div>
                        </form>
                        @endif
                    @endif
                    @if (session('import_errors'))
                        <div class="alert alert-danger mt-20 mb-0">
                            <ul class="mb-0">
                                @foreach (session('import_errors') as $importError)
                                    <li>{{ $importError }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12 mb-30">
                <div class="white-box">
                    <div class="row align-items-center mb-20">
                    <div class="col-lg-12 no-gutters">
                        <div class="main-title">
                            <h3 class="mb-0">@lang('exam.question_list')</h3>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="url" id="url" value="{{URL::to('/')}}">
                <input type="hidden" id="online_exam_id_ajax" name="online_exam_id" value="{{ @$online_exam->id}}">

                <div class="row">
                    <div class="col-lg-12">
                        <x-table>
                            <table id="table_id" class="table pb-120" cellspacing="0" width="100%">
                                <thead>
                                    <tr>
                                        <th>@lang('common.sl')</th>
                                        <th>@lang('exam.group')</th>
                                        <th>@lang('common.type')</th>
                                        <th>@lang('exam.question')</th>
                                        <th>@lang('exam.marks')</th>
                                        <th>@lang('common.action')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $total_marks = 0; @endphp
                                    @foreach($question_banks as $question_bank)
                                    @php $total_marks += $question_bank->mark; @endphp
                                    <tr class="abc">
                                        <td data-order="{{ $question_bank->id }}">
                                            <input data-id="{{ @$question_bank->id}}" type="checkbox" id="question{{ @$question_bank->id}}" class="common-checkbox" name="questions[]" value="{{ @$question_bank->id}}" {{in_array(@$question_bank->id, @@$already_assigned)? 'checked': ''}}>
                                            <label for="question{{@$question_bank->id}}"></label>
                                        </td>
                                        <td>{{@$question_bank->questionGroup !=""?@$question_bank->questionGroup->title:""}}</td>
                                        <td>
                                            @if(@$question_bank->type == "M")
                                                {{'Multiple Choice'}}
                                            @elseif(@$question_bank->type == "MI")
                                            @lang('exam.multiple_image')
                                            @elseif(@$question_bank->type == "F")
                                                {{'Fill In The Blanks'}}
                                            @else
                                                {{'True False'}}
                                            @endif
                                        </td>
                                        <td>{{@$question_bank->question}}</td>
                                        <td>{{@$question_bank->marks}}</td>
                                        <td>
                                            <x-drop-down>
                                                    <a class="dropdown-item modalLink" data-modal-size="modal-lg" title="View Question"  href="{{route('view_online_question_modal', [$question_bank->id])}}" >@lang('common.view')</a>
                                            </x-drop-down>
                                        </td>
                                    </tr>
                                    @endforeach
                                    <!-- <tr>
                                        <td colspan="5" align="center">
                                            <button class="primary-btn fix-gr-bg">
                                                <span class="ti-check"></span>
                                                save Questions
                                            </button>
                                        </td>
                                    </tr> -->
                                </tbody>
                            </table>
                        </x-table>
                    </div>
                </div>
                </div>
                {{-- {{ Form::close() }} --}}
            </div>
        </div>
    </div>
</section>
<div class="modal fade admin-query" id="deleteOnlineExamQuestion" >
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
                    <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.cancel')</button>
                     {{ Form::open(['route' => 'online-exam-question-delete', 'method' => 'POST', 'enctype' => 'multipart/form-data']) }}
                     <input type="hidden" name="id" id="online_exam_question_id">
                    <button class="primary-btn fix-gr-bg" type="submit">@lang('common.delete')</button>
                     {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
</div>
@include('backEnd.examination.partials.publish_exam_code_modal')
@endsection
@include('backEnd.partials.data_table_js')
@push('script')
<script>
$(function () {
    if ($.fn.DataTable.isDataTable('#table_id')) {
        $('#table_id').DataTable().order([0, 'desc']).draw();
    }
});

$(document).on('change','.common-checkbox',function (){
        let url = $("#url").val();
        let onlineExamId=$("#online_exam_id_ajax").val();
        let questionBankId = $(this).val();
        let checkbox='';
        if ($(this).is(':checked'))
            {
                checkbox = $(this).val();
            }
        $.ajax({
            type:"POST",
            dataType:"Json",
            data:{questions:questionBankId,online_exam_id:onlineExamId,checkbox:checkbox},
            url:url + "/" + "online-exam-question-assign",
            success:function(data){
                if (data == "success") {
                    toastr.success('Operation successful', 'Successful', {
                    timeOut: 5000
                    })
                } else {
                    toastr.error('Operation Failed', 'Failed', {
                    timeOut: 5000
                    })
                }
            }
        });
});
</script>
@endpush