@if (!moduleStatusCheck('University'))
    <div class="marks-bulk-box">
        <h4>@lang('exam.marks_bulk_upload')</h4>
        <p>@lang('exam.marks_bulk_hint')</p>
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if (session('marks_bulk_errors'))
            <div class="alert alert-danger">
                <strong>Upload stopped. No marks were saved.</strong>
                <ul class="mb-0 pl-3 mt-2">
                    @foreach (session('marks_bulk_errors') as $bulkError)
                        <li>{{ $bulkError }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="marks-bulk-actions">
            <form method="POST" action="{{ route('marks_register_create_template') }}" id="marks_bulk_download_form">
                @csrf
                <input type="hidden" name="exam" value="{{ $exam_id ?? old('exam') }}">
                <input type="hidden" name="class" value="{{ $class_id ?? old('class') }}">
                <input type="hidden" name="section" value="{{ $section_id ?? old('section') }}">
                <input type="hidden" name="subject" value="{{ $subject_id ?? old('subject') }}">
                <button type="submit" class="primary-btn small fix-gr-bg">
                    <span class="ti-download pr-2"></span>
                    @lang('exam.marks_download_template')
                </button>
            </form>
            <form method="POST" action="{{ route('marks_register_create_upload') }}" enctype="multipart/form-data" id="marks_bulk_upload_form">
                @csrf
                <input type="hidden" name="exam" value="{{ $exam_id ?? old('exam') }}">
                <input type="hidden" name="class" value="{{ $class_id ?? old('class') }}">
                <input type="hidden" name="section" value="{{ $section_id ?? old('section') }}">
                <input type="hidden" name="subject" value="{{ $subject_id ?? old('subject') }}">
                <label class="mb-0">
                    <span class="sr-only">@lang('exam.marks_bulk_file')</span>
                    <input type="file" name="marks_file" accept=".xlsx,.xls,.csv" required>
                </label>
                <button type="submit" class="primary-btn small fix-gr-bg">
                    <span class="ti-upload pr-2"></span>
                    @lang('exam.marks_upload_template')
                </button>
            </form>
        </div>
    </div>
@endif
