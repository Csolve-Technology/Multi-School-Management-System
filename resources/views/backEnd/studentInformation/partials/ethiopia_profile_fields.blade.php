@php
    $showEthiopia = function (string $field) {
        return is_show($field);
    };
    $label = function (string $group, $value) {
        if ($value === null || $value === '') {
            return '';
        }
        return config("student_ethiopia.{$group}.{$value}", $value);
    };
@endphp

@if ($showEthiopia('admission_type'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.admission_type')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ $label('admission_types', @$student_detail->admission_type) }}</div></div>
        </div>
    </div>
@endif
@php
    $viewMiddleName = trim((string) (@$student_detail->middle_name ?? ''));
    if ($viewMiddleName === '') {
        $viewMiddleName = trim((string) optional(@$student_detail->parents)->fathers_name);
    }
@endphp
<div class="single-info">
    <div class="row">
        <div class="col-lg-5 col-md-6"><div class="">@lang('student.middle_name')</div></div>
        <div class="col-lg-7 col-md-7"><div class="">{{ $viewMiddleName }}</div></div>
    </div>
</div>
@if ($showEthiopia('disability'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.disability')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ $label('disability_options', @$student_detail->disability) }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('disability') || $showEthiopia('disability_description'))
    @if (@$student_detail->disability === 'yes' || @$student_detail->disability_description)
        <div class="single-info">
            <div class="row">
                <div class="col-lg-5 col-md-6"><div class="">@lang('student.disability_description')</div></div>
                <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->disability_description }}</div></div>
            </div>
        </div>
    @endif
@endif
@if ($showEthiopia('country_of_birth'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.country_of_birth')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->country_of_birth }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('region_of_birth'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.region_of_birth')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->region_of_birth }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('zone_of_birth'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.zone_of_birth')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->zone_of_birth }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('woreda_of_birth'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.woreda_of_birth')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->woreda_of_birth }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('nationality'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.nationality')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->nationality }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('region'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.region')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->region }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('zone'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.zone')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->zone }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('woreda'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.woreda')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->woreda }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('kebele'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.kebele')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->kebele }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('area'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.area')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ @$student_detail->area }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('student_economic_status'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.student_economic_status')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ $label('economic_status', @$student_detail->student_economic_status) }}</div></div>
        </div>
    </div>
@endif
@if ($showEthiopia('parent_status'))
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class="">@lang('student.parent_status')</div></div>
            <div class="col-lg-7 col-md-7"><div class="">{{ $label('parent_status', @$student_detail->parent_status) }}</div></div>
        </div>
    </div>
@endif
