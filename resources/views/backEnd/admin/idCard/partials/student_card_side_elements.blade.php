@foreach (($elements ?? []) as $el)
    @if (($el['visible'] ?? true) === false)
        @continue
    @endif
    @php
        $id = $el['id'] ?? '';
        $type = $el['type'] ?? 'field';
        $field = $el['field'] ?? $id;
        $style = 'left:'.(($el['x'] ?? 0) * $scale).'px;'
            .'top:'.(($el['y'] ?? 0) * $scale).'px;'
            .'width:'.(($el['w'] ?? 20) * $scale).'px;'
            .'height:'.(($el['h'] ?? 5) * $scale).'px;'
            .'font-size:'.((($el['fontSize'] ?? 8) * ($scale / 3.2))).'px;'
            .'text-align:'.($el['align'] ?? 'left').';';
        $round = (($el['style'] ?? '') === 'round');
    @endphp
    <div class="el {{ $round ? 'round' : '' }}" style="{{ $style }}">
        @if ($type === 'qr' || $id === 'qr_code')
            <div class="qr-box stu-idc-qr"
                 data-qr-url="{{ $profileUrl ?? url('/frontend-single-student-details/' . $student->id) }}"
                 title="Opens student public profile">
                <img src="{{ route('id-card-qr', ['student' => $student->id, 'size' => 200]) }}"
                     alt="QR"
                     decoding="async">
            </div>
        @elseif ($type === 'image')
            @php
                $src = '';
                if ($id === 'student_photo') {
                    $src = !empty($values['student_photo'])
                        ? asset($values['student_photo'])
                        : ($id_card && $id_card->profile_image ? asset($id_card->profile_image) : asset('public/backEnd/id_card/img/thumb.png'));
                } elseif ($id === 'guardian_photo') {
                    $src = !empty($values['guardian_photo'])
                        ? asset($values['guardian_photo'])
                        : asset('public/backEnd/id_card/img/thumb.png');
                } elseif ($id === 'school_logo') {
                    $src = !empty($values['school_logo'])
                        ? asset($values['school_logo'])
                        : asset(generalSetting()->logo ?? 'public/backEnd/img/logo.png');
                } elseif ($id === 'stamp') {
                    $src = !empty($values['stamp']) ? asset($values['stamp']) : '';
                } elseif ($id === 'signature') {
                    $src = !empty($values['signature']) ? asset($values['signature']) : '';
                }
            @endphp
            @if ($src)
                <img src="{{ $src }}" alt="{{ $id }}" decoding="async">
            @endif
        @elseif ($type === 'text')
            {{ $values[$id] ?? ($id === 'id_title' ? 'STUDENT ID' : '') }}
        @else
            @php $val = $values[$field] ?? ''; @endphp
            <span class="lbl">{{ $el['label'] ?? ucfirst(str_replace('_', ' ', $field)) }}:</span>
            {{ ($val !== '' && $val !== null) ? $val : '—' }}
        @endif
    </div>
@endforeach
