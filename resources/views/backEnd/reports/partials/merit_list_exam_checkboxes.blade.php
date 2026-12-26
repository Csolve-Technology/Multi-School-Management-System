@php
    $allExamIds = collect($exams)->pluck('id')->map(function ($id) {
        return (string) $id;
    })->all();
    if (session()->hasOldInput()) {
        $selectedExamIds = array_map('strval', (array) old('exams', []));
    } elseif (!empty($InputExamIds)) {
        $selectedExamIds = array_map('strval', (array) $InputExamIds);
    } else {
        $selectedExamIds = $allExamIds;
    }
@endphp
<div class="col-lg-12 mt-15 roster-exam-filter">
    <label class="primary_input_label d-block">
        @lang('reports.roster_exams') <span class="text-danger">*</span>
    </label>
    <p class="roster-exam-hint mb-10">@lang('reports.roster_exam_hint')</p>
    <div class="roster-exam-checks">
        <label class="roster-exam-check roster-exam-all">
            <input type="checkbox" id="roster_select_all_exams" {{ count($selectedExamIds) === count($allExamIds) && count($allExamIds) ? 'checked' : '' }}>
            <span>@lang('reports.roster_select_all_exams')</span>
        </label>
        @foreach($exams as $examOption)
            <label class="roster-exam-check">
                <input type="checkbox" class="roster-exam-checkbox" name="exams[]" value="{{ $examOption->id }}" {{ in_array((string) $examOption->id, $selectedExamIds, true) ? 'checked' : '' }}>
                <span>{{ $examOption->title }}</span>
            </label>
        @endforeach
    </div>
    @if ($errors->has('exams') || $errors->has('exams.*'))
        <span class="text-danger d-block mt-10" role="alert">{{ $errors->first('exams') ?: $errors->first('exams.*') }}</span>
    @endif
</div>
