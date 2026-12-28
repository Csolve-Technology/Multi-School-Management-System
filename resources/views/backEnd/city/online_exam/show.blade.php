@extends('backEnd.master')
@section('title')
    @lang('exam.city_online_exam')
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>{{ $exam->title }}</h1>
                <div class="bc-pages">
                    <a href="{{ route('city.dashboard') }}">@lang('common.dashboard')</a>
                    <a href="{{ route('city.online-exam') }}">@lang('exam.city_online_exam')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box mb-20">
                <p>@lang('exam.exam_scope_city') — {{ $exam->date }} {{ $exam->start_time }} - {{ $exam->end_time }}</p>
                <p>
                    @if ((int) $exam->shuffle_enabled === 1)
                        {{ __('exam.shuffle_times_value', ['count' => $exam->shuffle_times]) }}
                    @else
                        @lang('exam.shuffle_off')
                    @endif
                </p>
                @if (!empty($canAddTime))
                    <form method="POST" action="{{ route('city.online-exam.add-time', $exam->id) }}" class="mb-20">
                        @csrf
                        <label>@lang('exam.online_exam_add_minutes')</label>
                        <input class="primary_input_field" type="number" name="minutes" min="1" max="120" value="15" required>
                        <button type="submit" class="primary-btn fix-gr-bg mt-10">@lang('exam.online_exam_add_time')</button>
                        <p class="mt-10">@lang('exam.online_exam_add_time_hint')</p>
                    </form>
                @endif
                @if ((int) $exam->status !== 1)
                    <form method="POST" action="{{ route('city.online-exam.publish', $exam->id) }}" class="mb-20">
                        @csrf
                        <button type="submit" class="primary-btn fix-gr-bg">Publish</button>
                    </form>
                @endif
                <h4 class="mb-15">@lang('exam.online_exam_question')</h4>
                <p><a href="{{ route('city.online-exam.template') }}">@lang('common.download')</a></p>
                <form method="POST" action="{{ route('city.online-exam.import', $exam->id) }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="question_file" accept=".csv,.xls,.xlsx" required>
                    <button type="submit" class="primary-btn fix-gr-bg mt-10">@lang('common.upload')</button>
                </form>
                @if (session('import_errors'))
                    <ul class="text-danger mt-15">
                        @foreach (session('import_errors') as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="white-box">
                <table class="table school-table-style" cellspacing="0" width="100%">
                    <thead>
                        <tr>
                            <th>@lang('common.school')</th>
                            <th>@lang('common.class')</th>
                            <th>@lang('common.subject')</th>
                            <th>@lang('common.section')</th>
                            <th>@lang('exam.exam_code')</th>
                            <th>@lang('exam.exam_share_link')</th>
                            <th>@lang('common.status')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($targets as $target)
                            <tr>
                                <td>{{ optional($target->school)->school_name }}</td>
                                <td>{{ $target->class_name ?: $target->class_id }}</td>
                                <td>{{ $target->subject_name ?: $target->subject_id }}</td>
                                <td>{{ $target->section_names ?: '-' }}</td>
                                <td>{{ optional($target->school_exam)->exam_code ?: '-' }}</td>
                                <td>
                                    @if (optional($target->school_exam)->share_token || optional($target->school_exam))
                                        <button type="button" class="primary-btn small fix-gr-bg copy-online-exam-link-btn"
                                                data-link="{{ $target->school_exam->shareUrl() }}">
                                            @lang('exam.exam_share_link_copy')
                                        </button>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ optional($target->school_exam) && (int) $target->school_exam->status === 1 ? __('exam.published') : __('common.pending') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endsection
@push('script')
<script>
    $(document).on('click', '.copy-online-exam-link-btn', function () {
        var link = ($(this).data('link') || '').trim();
        if (!link) {
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(link).then(function () {
                toastr.success("@lang('exam.exam_share_link_copied')");
            });
        } else {
            var $tmp = $('<input>');
            $('body').append($tmp);
            $tmp.val(link).select();
            document.execCommand('copy');
            $tmp.remove();
            toastr.success("@lang('exam.exam_share_link_copied')");
        }
    });
</script>
@endpush
