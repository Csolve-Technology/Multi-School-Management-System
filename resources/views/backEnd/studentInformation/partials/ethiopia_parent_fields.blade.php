{{-- Parent education + family head gender. Expects optional $parents on edit. --}}
@php
    $p = $parents ?? null;
    $educationLevels = config('student_ethiopia.education_levels', []);
    $familyHeadGender = config('student_ethiopia.family_head_gender', []);
@endphp

@if (is_show('fathers_education_level'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.fathers_education_level')
                @if (is_required('fathers_education_level') == true)<span class="text-danger"> *</span>@endif
            </label>
            <select class="primary_select form-control{{ $errors->has('fathers_education_level') ? ' is-invalid' : '' }}"
                name="fathers_education_level" id="fathers_education_level">
                <option data-display="@lang('student.fathers_education_level')" value="">@lang('student.fathers_education_level')</option>
                @foreach ($educationLevels as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('fathers_education_level', optional($p)->fathers_education_level) == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('fathers_education_level'))
                <span class="text-danger">{{ $errors->first('fathers_education_level') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('mothers_education_level'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.mothers_education_level')
                @if (is_required('mothers_education_level') == true)<span class="text-danger"> *</span>@endif
            </label>
            <select class="primary_select form-control{{ $errors->has('mothers_education_level') ? ' is-invalid' : '' }}"
                name="mothers_education_level" id="mothers_education_level">
                <option data-display="@lang('student.mothers_education_level')" value="">@lang('student.mothers_education_level')</option>
                @foreach ($educationLevels as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('mothers_education_level', optional($p)->mothers_education_level) == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('mothers_education_level'))
                <span class="text-danger">{{ $errors->first('mothers_education_level') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('family_head_gender'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.family_head_gender')
                @if (is_required('family_head_gender') == true)<span class="text-danger"> *</span>@endif
            </label>
            <select class="primary_select form-control{{ $errors->has('family_head_gender') ? ' is-invalid' : '' }}"
                name="family_head_gender" id="family_head_gender">
                <option data-display="@lang('student.family_head_gender')" value="">@lang('student.family_head_gender')</option>
                @foreach ($familyHeadGender as $value => $label)
                    <option value="{{ $value }}"
                        {{ old('family_head_gender', optional($p)->family_head_gender) == $value ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('family_head_gender'))
                <span class="text-danger">{{ $errors->first('family_head_gender') }}</span>
            @endif
        </div>
    </div>
@endif
