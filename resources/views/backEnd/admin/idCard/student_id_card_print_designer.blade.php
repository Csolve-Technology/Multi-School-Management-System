<!DOCTYPE html>
<html>
<head>
    <title>@lang('student.student_id_card')</title>
    <style>
        @page { size: auto; margin: 8mm; }
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 0; background: #fff; }
        .sheet { display: grid; grid-template-columns: repeat(2, 1fr); grid-gap: {{ (int)($gridGap ?? 10) }}px; justify-content: center; padding: 10px; }
        .pair { break-inside: avoid; page-break-inside: avoid; margin-bottom: 12px; }
        .card-side {
            position: relative;
            background-size: 100% 100%;
            background-repeat: no-repeat;
            background-position: center;
            background-color: #fff;
            overflow: hidden;
            border: 1px solid #eee;
            margin-bottom: 6px;
        }
        .el { position: absolute; box-sizing: border-box; overflow: hidden; line-height: 1.15; color: #111; }
        .el img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .el.round img, .el.round { border-radius: 50%; }
        .el .lbl { font-weight: 700; }
        .print-btn { margin: 12px; }
        @media print {
            .print-btn { display: none !important; }
            .sheet { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
<button class="print-btn" onclick="window.print()">Print</button>
<div class="sheet">
@php
    $cardW = $layout['card']['width_mm'] ?? ($id_card->pl_width ?: 86);
    $cardH = $layout['card']['height_mm'] ?? ($id_card->pl_height ?: 54);
    $frontBg = $id_card->background_img ? asset($id_card->background_img) : asset('public/backEnd/id_card/img/horizontal_bg.png');
    $backBg = $id_card->background_img_back ? asset($id_card->background_img_back) : $frontBg;
@endphp

@foreach($s_students as $student)
    @if((int)$role_id !== 2)
        @continue
    @endif
    @php
        $values = \App\Services\IdCardDesignerService::resolveStudentValues($student, $id_card);
    @endphp
    <div class="pair">
        @foreach(['front' => $frontBg, 'back' => $backBg] as $side => $bg)
            <div class="card-side" style="width:{{ $cardW }}mm;height:{{ $cardH }}mm;background-image:url('{{ $bg }}');">
                @foreach(($layout[$side] ?? []) as $el)
                    @if(($el['visible'] ?? true) === false)
                        @continue
                    @endif
                    @php
                        $id = $el['id'] ?? '';
                        $type = $el['type'] ?? 'field';
                        $field = $el['field'] ?? $id;
                        $style = 'left:'.($el['x'] ?? 0).'mm;top:'.($el['y'] ?? 0).'mm;width:'.($el['w'] ?? 20).'mm;height:'.($el['h'] ?? 5).'mm;font-size:'.($el['fontSize'] ?? 8).'pt;text-align:'.($el['align'] ?? 'left').';';
                        $round = (($el['style'] ?? '') === 'round');
                    @endphp
                    <div class="el {{ $round ? 'round' : '' }}" style="{{ $style }}">
                        @if($type === 'qr' || $id === 'qr_code')
                            <img src="{{ route('id-card-qr', ['student' => $student->id, 'size' => 200]) }}" alt="QR">
                        @elseif($type === 'image')
                            @php
                                $src = '';
                                if ($id === 'student_photo') {
                                    $src = !empty($values['student_photo']) ? asset($values['student_photo']) : ($id_card->profile_image ? asset($id_card->profile_image) : asset('public/backEnd/id_card/img/thumb.png'));
                                } elseif ($id === 'guardian_photo') {
                                    $src = !empty($values['guardian_photo']) ? asset($values['guardian_photo']) : asset('public/backEnd/id_card/img/thumb.png');
                                } elseif ($id === 'school_logo') {
                                    $src = !empty($values['school_logo']) ? asset($values['school_logo']) : asset('public/backEnd/img/logo.png');
                                } elseif ($id === 'stamp') {
                                    $src = !empty($values['stamp']) ? asset($values['stamp']) : '';
                                } elseif ($id === 'signature') {
                                    $src = !empty($values['signature']) ? asset($values['signature']) : '';
                                }
                            @endphp
                            @if($src)
                                <img src="{{ $src }}" alt="{{ $id }}">
                            @endif
                        @elseif($type === 'text')
                            {{ $values[$id] ?? ($id === 'id_title' ? 'STUDENT ID' : '') }}
                        @else
                            @php $val = $values[$field] ?? ''; @endphp
                            @if($val !== '' && $val !== null)
                                <span class="lbl">{{ $el['label'] ?? ucfirst(str_replace('_',' ',$field)) }}:</span>
                                {{ $val }}
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
@endforeach
</div>
</body>
</html>
