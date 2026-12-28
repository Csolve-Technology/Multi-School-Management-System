@extends('backEnd.master')

@section('title')
@lang('exam.view_question')
@endsection

@section('mainContent')
<section class="sms-breadcrumb mb-20">
    <div class="container-fluid">
        <div class="row justify-content-between">
            <h1>@lang('exam.view_question')</h1>
            <div class="bc-pages">
                <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                <a href="{{ route('student_view_result') }}">@lang('exam.view_result')</a>
                <a href="#">@lang('exam.view_question')</a>
            </div>
        </div>
    </div>
</section>
<section class="admin-visitor-area">
    <div class="container-fluid p-0">
        <div class="white-box">
            <div class="d-flex justify-content-between align-items-center mb-20">
                <h3 class="mb-0">@lang('exam.view_question')</h3>
                <a href="{{ route('student_view_result') }}" class="primary-btn small fix-gr-bg">@lang('common.back')</a>
            </div>
            @include('backEnd.studentPanel.partials.online_exam_review')
        </div>
    </div>
</section>
@endsection
