{{-- Location fields for current residence (region/zone/woreda/kebele/area). --}}
@php $s = $student ?? null; @endphp

@if (is_show('region'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.region')
                @if (is_required('region') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('region') ? ' is-invalid' : '' }}"
                type="text" name="region" value="{{ old('region', optional($s)->region) }}">
            @if ($errors->has('region'))
                <span class="text-danger">{{ $errors->first('region') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('zone'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.zone')
                @if (is_required('zone') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('zone') ? ' is-invalid' : '' }}"
                type="text" name="zone" value="{{ old('zone', optional($s)->zone) }}">
            @if ($errors->has('zone'))
                <span class="text-danger">{{ $errors->first('zone') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('woreda'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.woreda')
                @if (is_required('woreda') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('woreda') ? ' is-invalid' : '' }}"
                type="text" name="woreda" value="{{ old('woreda', optional($s)->woreda) }}">
            @if ($errors->has('woreda'))
                <span class="text-danger">{{ $errors->first('woreda') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('kebele'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.kebele')
                @if (is_required('kebele') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('kebele') ? ' is-invalid' : '' }}"
                type="text" name="kebele" value="{{ old('kebele', optional($s)->kebele) }}">
            @if ($errors->has('kebele'))
                <span class="text-danger">{{ $errors->first('kebele') }}</span>
            @endif
        </div>
    </div>
@endif

@if (is_show('area'))
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for="">@lang('student.area')
                @if (is_required('area') == true)<span class="text-danger"> *</span>@endif
            </label>
            <input class="primary_input_field form-control{{ $errors->has('area') ? ' is-invalid' : '' }}"
                type="text" name="area" value="{{ old('area', optional($s)->area) }}">
            @if ($errors->has('area'))
                <span class="text-danger">{{ $errors->first('area') }}</span>
            @endif
        </div>
    </div>
@endif
