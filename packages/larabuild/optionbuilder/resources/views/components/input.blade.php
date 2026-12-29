@php
$name = '';
$id = !empty($id) ? $id : '';

if( !empty($repeater_id) ){
if( !empty($parent_rep) ){
$name = "$parent_rep".'['.$repeater_id.']['.$index.']['.$id.']';
}else{
$name = "$repeater_id".'['.$index.']['.$id.']';
}
}else{
$name = $id;
}
$isEditor = ($type ?? '') === 'editor';
@endphp
@if( !empty($repeater_type) && $repeater_type == 'single' )
<div class="op-tooltip">
    @if($isEditor)
    <textarea @if(!empty($parent_rep)) data-parent_rep="{{$parent_rep}}" @endif data-id="{{ $id ?? '' }}" name="{{ $name }}"
        class="d-none op-input-field form-control {{ $class ?? '' }} op-editor"
        placeholder="{{ $placeholder ?? '' }}">{{ $value ?? '' }}</textarea>
    @else
    <input type="{{ $type }}" @if(!empty($parent_rep)) data-parent_rep="{{$parent_rep}}"
        @endif data-id="{{ $id ?? '' }}" name="{{ $name }}" value="{{ $value ?? '' }}"
        class="op-input-field form-control {{ $class ?? '' }}"
        placeholder="{{ $placeholder ?? '' }}">
    @endif
    @if( !empty($hint['content']) && !$isEditor )
    <a class="op-infotips icon-alert-circle" href="javascript:void(0);" data-tippy-content="{{ $hint['content'] }}"
        data-tippy-interactive="true" data-tippy-placement="top-start"></a>
    @endif
</div>
@else
<li class="form-group-wrap">
    @if( !empty($label_title) )
    <div class="form-group-half">
        <div class="op-textcontent">
            <h6>
                {!! $label_title !!}
                @if( empty($repeater_id) && config('optionbuilder.developer_mode') == 'yes' )
                <span class="op-alert">setting(‘{{ $tab_key }}.{{$id}}’)</span>
                @endif
            </h6>
            @if( !empty( $label_desc) )
            <em>{!! $label_desc !!}</em>
            @endif
        </div>
    </div>
    @endif
    <div class="form-group-half">
        <div class="op-textcontent">
            <div class="op-tooltip">
                @if( !empty($hint['content']) && !$isEditor )
                <a class="op-infotips icon-alert-circle" href="javascript:void(0);"
                    data-tippy-content="{{ $hint['content'] }}" data-tippy-interactive="true"
                    data-tippy-placement="top-start"></a>
                @endif
                @if($isEditor)
                <textarea @if(!empty($parent_rep)) data-parent_rep="{{$parent_rep}}" @endif
                    data-id="{{ $id ?? '' }}" name="{{ $name }}"
                    class="op-input-field form-control {{ $class ?? '' }} op-editor {{ !empty($put_env) ? 'put-to-env' : '' }}"
                    placeholder="{{ $placeholder ?? '' }}">{{ $value ?? '' }}</textarea>
                @else
                <input type="{{ $type }}" @if(!empty($parent_rep))
                    data-parent_rep="{{$parent_rep}}" @endif data-id="{{ $id ?? '' }}" name="{{ $name }}"
                    value="{{ $value ?? '' }}"
                    class="op-input-field form-control {{ $class ?? '' }} {{ !empty($put_env) ? 'put-to-env' : '' }}"
                    placeholder="{{ $placeholder ?? '' }}">
                @endif
            </div>
            @if( !empty($field_desc) )<span>{!! $field_desc !!}</span> @endif
        </div>
    </div>
</li>
@endif
