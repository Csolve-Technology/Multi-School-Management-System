{{--
  Extra personal / address / status fields for Ethiopian city reporting.
  Expects: $mode ('create'|'edit'), optional $student on edit.
--}}
@php
    $s = $student ?? null;
    $admissionTypes = config('student_ethiopia.admission_types', []);
    $disabilityOpts = config('student_ethiopia.disability_options', []);
    $economicOpts = config('student_ethiopia.economic_status', []);
    $parentStatusOpts = config('student_ethiopia.parent_status', []);
@endphp

@if (is_show('admission_type'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.admission_type')
                @if (is_required('admission_type') == true)<span class="text-danger"> *</span>@endif
            </label>
            <select class="primary_select form-control{{ $errors->has('admission_type') ? ' is-invalid' : '' }}"
                name="admission_type" id="admission_type">
                <option data-display="@lang('student.admission_type')" value="">@lang('student.admission_type')</option>
                @foreach ($admissionTypes as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('admission_type', optional($s)->admission_type) == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('admission_type'))
                <span class="text-danger">{{ $errors->first('admission_type') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('middle_name'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.middle_name')
                @if (is_required('middle_name') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('middle_name') ? ' is-invalid' : '' }}"
                type="text" name="middle_name"
                value="{{ old('middle_name', optional($s)->middle_name) }}">
            @if ($errors->has('middle_name'))
                <span class="text-danger">{{ $errors->first('middle_name') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('disability'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.disability')
                @if (is_required('disability') == true)<span class="text-danger"> *</span>@endif
            </label>
            <select class="primary_select form-control{{ $errors->has('disability') ? ' is-invalid' : '' }}"
                name="disability" id="student_disability">
                <option data-display="@lang('student.disability')" value="">@lang('student.disability')</option>
                @foreach ($disabilityOpts as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('disability', optional($s)->disability) == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('disability'))
                <span class="text-danger">{{ $errors->first('disability') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('disability_description') || is_show('disability'))
    @php
        $disabilityVal = old('disability', optional($s)->disability);
        $showDesc = $disabilityVal === 'yes';
    @endphp
    <div class="col-lg-6 mt-4 {{ $showDesc ? '' : 'd-none' }}" id="disability_description_wrap">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.disability_description')
                @if (is_required('disability_description') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('disability_description') ? ' is-invalid' : '' }}"
                type="text" name="disability_description" id="disability_description"
                value="{{ old('disability_description', optional($s)->disability_description) }}">
            @if ($errors->has('disability_description'))
                <span class="text-danger">{{ $errors->first('disability_description') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('country_of_birth'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.country_of_birth')
                @if (is_required('country_of_birth') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('country_of_birth') ? ' is-invalid' : '' }}"
                type="text" name="country_of_birth"
                value="{{ old('country_of_birth', optional($s)->country_of_birth) }}">
            @if ($errors->has('country_of_birth'))
                <span class="text-danger">{{ $errors->first('country_of_birth') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('region_of_birth'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.region_of_birth')
                @if (is_required('region_of_birth') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('region_of_birth') ? ' is-invalid' : '' }}"
                type="text" name="region_of_birth"
                value="{{ old('region_of_birth', optional($s)->region_of_birth) }}">
            @if ($errors->has('region_of_birth'))
                <span class="text-danger">{{ $errors->first('region_of_birth') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('zone_of_birth'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.zone_of_birth')
                @if (is_required('zone_of_birth') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('zone_of_birth') ? ' is-invalid' : '' }}"
                type="text" name="zone_of_birth"
                value="{{ old('zone_of_birth', optional($s)->zone_of_birth) }}">
            @if ($errors->has('zone_of_birth'))
                <span class="text-danger">{{ $errors->first('zone_of_birth') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('woreda_of_birth'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.woreda_of_birth')
                @if (is_required('woreda_of_birth') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('woreda_of_birth') ? ' is-invalid' : '' }}"
                type="text" name="woreda_of_birth"
                value="{{ old('woreda_of_birth', optional($s)->woreda_of_birth) }}">
            @if ($errors->has('woreda_of_birth'))
                <span class="text-danger">{{ $errors->first('woreda_of_birth') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('nationality'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.nationality')
                @if (is_required('nationality') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('nationality') ? ' is-invalid' : '' }}"
                type="text" name="nationality"
                value="{{ old('nationality', optional($s)->nationality) }}">
            @if ($errors->has('nationality'))
                <span class="text-danger">{{ $errors->first('nationality') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('student_economic_status'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.student_economic_status')
                @if (is_required('student_economic_status') == true)<span class="text-danger"> *</span>@endif
            </label>
            <select class="primary_select form-control{{ $errors->has('student_economic_status') ? ' is-invalid' : '' }}"
                name="student_economic_status">
                <option data-display="@lang('student.student_economic_status')" value="">@lang('student.student_economic_status')</option>
                @foreach ($economicOpts as $value => $label)
                    <option value="{{ $value }}"
                        {{ (string) old('student_economic_status', optional($s)->student_economic_status) === (string) $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('student_economic_status'))
                <span class="text-danger">{{ $errors->first('student_economic_status') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('parent_status'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.parent_status')
                @if (is_required('parent_status') == true)<span class="text-danger"> *</span>@endif
            </label>
            <select class="primary_select form-control{{ $errors->has('parent_status') ? ' is-invalid' : '' }}"
                name="parent_status">
                <option data-display="@lang('student.parent_status')" value="">@lang('student.parent_status')</option>
                @foreach ($parentStatusOpts as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('parent_status', optional($s)->parent_status) == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('parent_status'))
                <span class="text-danger">{{ $errors->first('parent_status') }}</span>
            @endif
        </div>
    </div>
@endif
