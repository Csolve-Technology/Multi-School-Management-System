@extends('backEnd.master')
@section('title')
    @lang('exam.online_exam')
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('exam.online_exam')</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    @if (Auth::user()->role_id == 2)
                        <a href="{{ route('student_online_exam') }}">@lang('exam.online_exam')</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box">
                @if (!empty($exam) && empty($message))
                    <h3 class="mb-15">{{ $exam->title }}</h3>
                @endif

                @if (!empty($message))
                    <p class="mb-20">{{ $message }}</p>
                    @if (Auth::user()->role_id == 2)
                        <a href="{{ route('student_online_exam') }}" class="primary-btn fix-gr-bg">@lang('exam.online_exam')</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="primary-btn fix-gr-bg">@lang('common.dashboard')</a>
                    @endif
                @elseif (!empty($needsCode))
                    <p class="text-muted mb-20">@lang('exam.enter_exam_code_hint')</p>
                    <div class="primary_input mb-15" style="max-width: 320px;">
                        <label class="primary_input_label" for="shared_exam_code_input">@lang('exam.exam_code') <span class="text-danger">*</span></label>
                        <input type="text"
                               id="shared_exam_code_input"
                               class="primary_input_field text-uppercase"
                               maxlength="6"
                               autocomplete="off"
                               placeholder="XXXXXX">
                        <span class="text-danger" id="shared_exam_code_error"></span>
                    </div>
                    <button type="button" class="primary-btn fix-gr-bg" id="sharedVerifyExamCodeBtn">@lang('exam.verify_and_start')</button>
                @endif
            </div>
        </div>
    </section>
@endsection
@if (!empty($needsCode))
@push('script')
<script>
    function submitSharedExamCode() {
        var code = ($('#shared_exam_code_input').val() || '').trim();
        var $btn = $('#sharedVerifyExamCodeBtn');
        var $error = $('#shared_exam_code_error');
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
                online_exam_id: {{ (int) $exam->id }},
                exam_code: code
            },
            success: function (res) {
                if (res.success && res.redirect) {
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
    $('#sharedVerifyExamCodeBtn').on('click', submitSharedExamCode);
    $('#shared_exam_code_input').on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            submitSharedExamCode();
        }
    });
</script>
@endpush
@endif
