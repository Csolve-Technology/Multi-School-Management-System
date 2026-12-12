@php
    $layout = $idCardLayout ?? \App\Services\IdCardDesignerService::defaultLayout();
    if (isset($id_card) && empty($idCardLayout)) {
        $layout = \App\Services\IdCardDesignerService::layoutFor($id_card);
    }
    $frontBg = isset($id_card) && $id_card->background_img ? asset($id_card->background_img) : asset('public/backEnd/id_card/img/horizontal_bg.png');
    $backBg = isset($id_card) && !empty($id_card->background_img_back) ? asset($id_card->background_img_back) : $frontBg;
    $cardW = $layout['card']['width_mm'] ?? 86;
    $cardH = $layout['card']['height_mm'] ?? 54;
    $scale = $previewScale ?? 3.2;
    $interactive = $interactive ?? true;
    $uid = $previewUid ?? (isset($id_card) ? 'card'.$id_card->id : 'live');
    $sample = [
        'student_name' => 'Lemi Ame Taha',
        'admission_no' => '234151556',
        'class' => '10C',
        'gender' => 'Female',
        'student_address' => 'Chefe Hara',
        'dob' => '2008E.C / 2016G.C',
        'fan' => '2795841285721597',
        'blood' => 'O+',
        'father_name' => 'Ame Taha',
        'mother_name' => 'Mother Name',
        'phone_number' => '0915444386',
        'guardian_name' => 'Abdurehman Abdella',
        'guardian_phone' => '0915444386',
        'academic_year' => date('Y') . '/' . (date('Y') + 1),
        'school_name' => generalSetting()->school_name ?? 'Mechara Secondary School',
        'id_title' => 'STUDENT ID',
        'website' => parse_url(config('app.url'), PHP_URL_HOST) ?: 'mmcityschool.com',
    ];
@endphp

@once
@push('css')
<style>
    .idc-sticky-preview .nav-tabs .nav-link { font-size: 13px; padding: 6px 14px; }
    .idc-preview {
        position: relative;
        margin: 0 auto;
        background-size: 100% 100%;
        background-repeat: no-repeat;
        background-position: center;
        border: 1px solid #ddd;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        overflow: hidden;
        background-color: #fff;
        max-width: 100%;
    }
    .idc-el {
        position: absolute;
        border: 1px dashed rgba(64,104,252,.45);
        background: rgba(255,255,255,.62);
        cursor: move;
        padding: 1px 3px;
        box-sizing: border-box;
        overflow: hidden;
        line-height: 1.15;
        user-select: none;
        color: #111;
    }
    .idc-preview:not(.idc-interactive) .idc-el {
        cursor: default;
        border-color: transparent;
        background: transparent;
    }
    .idc-el.active { border-color: #4068FC; background: rgba(64,104,252,.14); z-index: 5; }
    .idc-el.hidden-el { display: none !important; }
    .idc-el img { width: 100%; height: 100%; object-fit: cover; display:block; }
    .idc-el.round img, .idc-el.round { border-radius: 50%; }
    .idc-el .lbl { font-weight: 700; }
    .idc-qr-placeholder, .idc-img-placeholder {
        width: 100%; height: 100%; display:flex; align-items:center; justify-content:center;
        background:#f3f3f3; font-size:10px; text-transform:capitalize; border:1px solid #ccc;
    }
</style>
@endpush
@endonce

<div class="idc-sticky-preview" data-preview-uid="{{ $uid }}">
    <ul class="nav nav-tabs mb-15" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" data-toggle="tab" href="#idcPreviewFrontTab_{{ $uid }}" role="tab">Front</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#idcPreviewBackTab_{{ $uid }}" role="tab">Back</a>
        </li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="idcPreviewFrontTab_{{ $uid }}" role="tabpanel">
            <div id="previewFront{{ $interactive ? '' : '_'.$uid }}" class="idc-preview {{ $interactive ? 'idc-interactive' : '' }}" data-side="front"
                 style="width:{{ $cardW * $scale }}px;height:{{ $cardH * $scale }}px;background-image:url('{{ $frontBg }}');">
                @unless($interactive)
                    @include('backEnd.admin.idCard.partials.designer_preview_side', [
                        'elements' => $layout['front'] ?? [],
                        'scale' => $scale,
                        'sample' => $sample,
                        'id_card' => $id_card ?? null,
                        'side' => 'front',
                    ])
                @endunless
            </div>
        </div>
        <div class="tab-pane fade" id="idcPreviewBackTab_{{ $uid }}" role="tabpanel">
            <div id="previewBack{{ $interactive ? '' : '_'.$uid }}" class="idc-preview {{ $interactive ? 'idc-interactive' : '' }}" data-side="back"
                 style="width:{{ $cardW * $scale }}px;height:{{ $cardH * $scale }}px;background-image:url('{{ $backBg }}');">
                @unless($interactive)
                    @include('backEnd.admin.idCard.partials.designer_preview_side', [
                        'elements' => $layout['back'] ?? [],
                        'scale' => $scale,
                        'sample' => $sample,
                        'id_card' => $id_card ?? null,
                        'side' => 'back',
                    ])
                @endunless
            </div>
        </div>
    </div>
    @if($interactive)
        <p class="text-muted mt-15 mb-0 small text-center">Live preview updates as you drag and edit elements.</p>
    @endif
</div>
