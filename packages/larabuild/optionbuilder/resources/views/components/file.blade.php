@php
   $name = '';
    $id         = !empty($id) ? $id : '';
    
    if( !empty($repeater_id) ){
        if( !empty($parent_rep) ){
            $name = "$parent_rep".'['.$repeater_id.']['.$index.']['.$id.'][]';
        }else{
            $name = "$repeater_id".'['.$index.']['.$id.'][]';
            $repeater_id = "$repeater_id".'['.$index.']';
        }
    }else{

        $name = !empty($id) ? $id.'[]' : '';
    }

    $mediaItems = [];
    $rawMedia = $value ?? null;
    if (is_string($rawMedia) && $rawMedia !== '') {
        $decodedMedia = json_decode($rawMedia, true);
        $rawMedia = is_array($decodedMedia) ? $decodedMedia : null;
    }
    if (is_array($rawMedia)) {
        if (!empty($rawMedia['path']) || !empty($rawMedia['thumbnail'])) {
            $mediaItems[] = $rawMedia;
        } else {
            foreach ($rawMedia as $singleMedia) {
                if (is_string($singleMedia)) {
                    $decodedMedia = json_decode($singleMedia, true);
                    $singleMedia = is_array($decodedMedia) ? $decodedMedia : null;
                }
                if (is_array($singleMedia) && (!empty($singleMedia['path']) || !empty($singleMedia['thumbnail']))) {
                    $mediaItems[] = $singleMedia;
                }
            }
        }
    }
    $presentName = !empty($repeater_id) ? null : (($id ?: 'file') . '_pb_present');
@endphp
@if( !empty($repeater_type) && $repeater_type == 'single' )
    <ul class="op-upload-img">
        <li class="op-upload-img-info">
            <div class="op-uploads-img-data">
                <label> <em><i class="icon-plus"></i></em>
                    <input type="file" data-id="{{ $id ?? '' }}"  @if(!empty($parent_rep)) data-parent_rep="{{$parent_rep}}" @endif @if( !empty($repeater_id) ) data-repeater_id="{{$repeater_id}}" @endif data-max_size="{{$max_size ?? 1}}" data-ext="{{ !empty($ext) ? json_encode($ext) : '*'}}" accept="{{ !empty($ext) ?  join(',', array_map(function($ex){return('.'.$ex);}, $ext))  : '*' }}"  @if( !empty($multi) &&  $multi) data-multi_items="true" multiple @else data-multi_items="false"  @endif >
                </label>
            </div>
        </li>
        <li class="op-upload-img-info op-img-thumbnail d-none">
            <div class="op-upload-data">
                <figure>
                    <img src="#" >
                </figure>
                <div class="op-overlay-icon op-remove-file"><i class="icon-trash-2"></i></div>
                <input type="hidden" />
            </div>
        </li>
        @if( !empty($mediaItems) )
                @foreach($mediaItems as $single )
                    <li class="op-upload-img-info op-img-thumbnail">
                        <div class="op-upload-data">
                            <figure>
                                @php
                                    $previewUrl = asset('public/vendor/optionbuilder/images/file-preview.png');
                                    if (!empty($single['path']) && ($single['type'] ?? '') === 'image') {
                                        $previewUrl = function_exists('pbMediaUrl')
                                            ? (pbMediaUrl($single) ?: $previewUrl)
                                            : asset('public/storage/' . ltrim(str_replace('\\', '/', $single['path']), '/'));
                                    } elseif (!empty($single['thumbnail']) && ($single['type'] ?? '') === 'image') {
                                        $previewUrl = function_exists('pbMediaUrl')
                                            ? (pbMediaUrl($single) ?: $single['thumbnail'])
                                            : $single['thumbnail'];
                                    }
                                @endphp
                                <img src="{{ $previewUrl }}" >
                            </figure>
                            <div class="op-overlay-icon op-remove-file"><i class="icon-trash-2"></i></div>
                            <input type="hidden" name="{{ $name }}" value="{{json_encode($single)}}" />
                        </div>
                    </li>
                @endforeach
        @endif
    </ul>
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
                <ul class="op-upload-img">
                    <li class="op-upload-img-info">
                        <div class="op-uploads-img-data">
                            <label> <em><i class="icon-plus"></i></em>
                                <input type="file" data-id="{{ $id ?? '' }}" @if(!empty($parent_rep)) data-parent_rep="{{$parent_rep}}" @endif @if( !empty($repeater_id) ) data-repeater_id="{{$repeater_id}}"  @endif data-max_size="{{$max_size ?? 1}}" data-ext="{{ !empty($ext) ? json_encode($ext) : '*'}}" accept="{{ !empty($ext) ?  join(',', array_map(function($ex){return('.'.$ex);}, $ext))  : '*' }}"  @if( !empty($multi) &&  $multi) data-multi_items="true" multiple @else data-multi_items="false"  @endif >
                            </label>
                        </div>
                    </li>
                    <li class="op-upload-img-info op-img-thumbnail d-none">
                        <div class="op-upload-data">
                            <figure>
                                <img src="#" >
                            </figure>
                            <div class="op-overlay-icon op-remove-file"><i class="icon-trash-2"></i></div>
                            <input type="hidden" />
                        </div>
                    </li>
                    @if(!empty($presentName))
                        <input type="hidden" name="{{ $presentName }}" value="1">
                    @endif
                    @if( !empty($mediaItems) )
                            @foreach($mediaItems as $single )
                                <li class="op-upload-img-info op-img-thumbnail">
                                    <div class="op-upload-data">
                                        <figure>
                                            @php
                                                $previewUrl = asset('public/vendor/optionbuilder/images/file-preview.png');
                                                if (!empty($single['path']) && ($single['type'] ?? '') === 'image') {
                                                    $previewUrl = function_exists('pbMediaUrl')
                                                        ? (pbMediaUrl($single) ?: $previewUrl)
                                                        : asset('public/storage/' . ltrim(str_replace('\\', '/', $single['path']), '/'));
                                                }
                                            @endphp
                                            <img src="{{ $previewUrl }}" >
                                        </figure>
                                        <div class="op-overlay-icon op-remove-file"><i class="icon-trash-2"></i></div>
                                        <input type="hidden" name="{{ $name }}" value="{{json_encode($single)}}" />
                                    </div>
                                </li>
                            @endforeach
                    @endif
                </ul>
                @if( !empty($field_desc) )<span>{!! $field_desc !!}</span> @endif           
            </div>
        </div>
    </li>
@endif

