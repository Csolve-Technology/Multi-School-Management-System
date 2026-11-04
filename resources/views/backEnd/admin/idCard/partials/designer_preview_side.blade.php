@foreach(($elements ?? []) as $el)
    @if(($el['visible'] ?? true) === false)
        @continue
    @endif
    @php
        $id = $el['id'] ?? '';
        $type = $el['type'] ?? 'field';
        $field = $el['field'] ?? $id;
        $style = 'left:'.(($el['x'] ?? 0) * $scale).'px;top:'.(($el['y'] ?? 0) * $scale).'px;width:'.(($el['w'] ?? 20) * $scale).'px;height:'.(($el['h'] ?? 5) * $scale).'px;font-size:'.((($el['fontSize'] ?? 8) * ($scale / 3.2))).'px;text-align:'.($el['align'] ?? 'left').';';
        $round = (($el['style'] ?? '') === 'round');
    @endphp
    <div class="idc-el {{ $round ? 'round' : '' }}" style="{{ $style }}">
        @if($type === 'qr' || $id === 'qr_code')
            <div class="idc-qr-placeholder">QR</div>
        @elseif($type === 'image')
            @php
                $src = '';
                $card = $id_card ?? null;
                if ($id === 'student_photo') {
                    $src = ($card && !empty($card->profile_image)) ? asset($card->profile_image) : asset('public/backEnd/id_card/img/thumb.png');
                } elseif ($id === 'guardian_photo') {
                    $src = asset('public/backEnd/id_card/img/thumb.png');
                } elseif ($id === 'school_logo') {
                    $src = ($card && !empty($card->logo)) ? asset($card->logo) : asset(generalSetting()->logo ?? 'public/backEnd/img/logo.png');
                } elseif ($id === 'stamp') {
                    $src = ($card && !empty($card->stamp_img)) ? asset($card->stamp_img) : '';
                } elseif ($id === 'signature') {
                    $src = ($card && !empty($card->signature)) ? asset($card->signature) : '';
                }
            @endphp
            @if($src)
                <img src="{{ $src }}" alt="{{ $id }}">
            @else
                <div class="idc-img-placeholder">{{ str_replace('_', ' ', $id) }}</div>
            @endif
        @elseif($type === 'text')
            {{ $sample[$id] ?? ($id === 'id_title' ? 'STUDENT ID' : '') }}
        @else
            <span class="lbl">{{ $el['label'] ?? ucfirst(str_replace('_',' ',$field)) }}:</span>
            {{ $sample[$field] ?? 'Sample' }}
        @endif
    </div>
@endforeach
