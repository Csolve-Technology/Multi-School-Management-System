{{--
  Reusable student ID card front/back renderer.
  Expected: $student, optional $id_card, optional $layout, optional $values, optional $previewScale, optional $previewUid
--}}
@php
    $id_card = $id_card ?? null;
    $layout = $layout ?? ($id_card ? \App\Services\IdCardDesignerService::layoutForPreview($id_card) : \App\Services\IdCardDesignerService::defaultLayout());
    $values = $values ?? \App\Services\IdCardDesignerService::resolveStudentValues($student, $id_card);
    $cardW = $layout['card']['width_mm'] ?? ($id_card->pl_width ?? 86);
    $cardH = $layout['card']['height_mm'] ?? ($id_card->pl_height ?? 54);
    $scale = $previewScale ?? 3.5;
    $uid = $previewUid ?? ('stu' . $student->id);
    $frontBg = ($id_card && $id_card->background_img) ? asset($id_card->background_img) : asset('public/backEnd/id_card/img/horizontal_bg.png');
    $backBg = ($id_card && !empty($id_card->background_img_back)) ? asset($id_card->background_img_back) : $frontBg;
    $profileUrl = $values['profile_url'] ?? url('/frontend-single-student-details/' . $student->id);
@endphp

@once
<style>
    .stu-idc-wrap { max-width: 100%; }
    .stu-idc-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .stu-idc-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        align-items: start;
    }
    .stu-idc-panel h5 { font-size: 14px; margin-bottom: 10px; font-weight: 600; }
    .stu-idc-card {
        position: relative;
        margin: 0 auto;
        background-size: 100% 100%;
        background-repeat: no-repeat;
        background-position: center;
        background-color: #fff;
        border: 1px solid #ddd;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        overflow: hidden;
        max-width: 100%;
    }
    .stu-idc-card .el {
        position: absolute;
        box-sizing: border-box;
        overflow: hidden;
        line-height: 1.15;
        color: #111;
        padding: 0 1px;
        z-index: 2;
    }
    .stu-idc-card .el img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .stu-idc-card .el.round img,
    .stu-idc-card .el.round { border-radius: 50%; }
    .stu-idc-card .el .lbl { font-weight: 700; }
    .stu-idc-card .el .qr-box {
        width: 100%;
        height: 100%;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .stu-idc-card .el .qr-box img,
    .stu-idc-card .el .qr-box canvas,
    .stu-idc-card .el .qr-box table {
        width: 100% !important;
        height: 100% !important;
        max-width: 100%;
        max-height: 100%;
        object-fit: contain !important;
        display: block;
    }
    .stu-idc-empty { padding: 24px; text-align: center; color: #666; }
    .stu-idc-modal .modal-dialog { max-width: 920px; }
    .stu-idc-modal .stu-idc-grid { grid-template-columns: 1fr; }
    .stu-idc-modal .stu-idc-card { box-shadow: 0 8px 28px rgba(0,0,0,.18); }
    @media (max-width: 576px) {
        .stu-idc-card { transform-origin: top left; }
    }
</style>
@endonce

<div class="stu-idc-wrap" id="stuIdCardRoot_{{ $uid }}"
     data-student-name="{{ preg_replace('/[^A-Za-z0-9_\-]+/', '_', $student->full_name ?? 'student') }}"
     data-admission="{{ preg_replace('/[^A-Za-z0-9_\-]+/', '_', $student->admission_no ?? $student->id) }}"
     data-profile-url="{{ $profileUrl }}">
    <div class="stu-idc-actions">
        <button type="button" class="primary-btn small fix-gr-bg" data-toggle="modal" data-target="#stuIdCardViewModal_{{ $uid }}">
            View ID Card
        </button>
        <button type="button" class="primary-btn small fix-gr-bg stu-idc-dl" data-side="front" data-uid="{{ $uid }}">
            Download Front
        </button>
        <button type="button" class="primary-btn small fix-gr-bg stu-idc-dl" data-side="back" data-uid="{{ $uid }}">
            Download Back
        </button>
        <button type="button" class="primary-btn small tr-bg stu-idc-dl-both" data-uid="{{ $uid }}">
            Download Both (ZIP)
        </button>
    </div>

    <div class="stu-idc-grid" id="stuIdCardGrid_{{ $uid }}">
        @foreach (['front' => $frontBg, 'back' => $backBg] as $side => $bg)
            <div class="stu-idc-panel">
                <h5>{{ $side === 'front' ? 'Front' : 'Back' }}</h5>
                <div id="stuIdCard_{{ $side }}_{{ $uid }}"
                     class="stu-idc-card"
                     data-side="{{ $side }}"
                     style="width:{{ $cardW * $scale }}px;height:{{ $cardH * $scale }}px;background-image:url('{{ $bg }}');">
                    @include('backEnd.admin.idCard.partials.student_card_side_elements', [
                        'elements' => $layout[$side] ?? [],
                        'scale' => $scale,
                        'values' => $values,
                        'id_card' => $id_card,
                        'student' => $student,
                        'profileUrl' => $profileUrl,
                    ])
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Larger preview modal --}}
<div class="modal fade stu-idc-modal" id="stuIdCardViewModal_{{ $uid }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">ID Card Preview — {{ $student->full_name }}</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="stu-idc-grid">
                    @php $modalScale = max($scale * 1.55, 3.8); @endphp
                    @foreach (['front' => $frontBg, 'back' => $backBg] as $side => $bg)
                        <div class="stu-idc-panel mb-20">
                            <h5>{{ $side === 'front' ? 'Front' : 'Back' }}</h5>
                            <div id="stuIdCardModal_{{ $side }}_{{ $uid }}"
                                 class="stu-idc-card"
                                 data-side="{{ $side }}"
                                 style="width:{{ $cardW * $modalScale }}px;height:{{ $cardH * $modalScale }}px;background-image:url('{{ $bg }}');">
                                @include('backEnd.admin.idCard.partials.student_card_side_elements', [
                                    'elements' => $layout[$side] ?? [],
                                    'scale' => $modalScale,
                                    'values' => $values,
                                    'id_card' => $id_card,
                                    'student' => $student,
                                    'profileUrl' => $profileUrl,
                                ])
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="primary-btn tr-bg" data-dismiss="modal">Close</button>
                <button type="button" class="primary-btn fix-gr-bg stu-idc-dl" data-side="front" data-uid="{{ $uid }}">Download Front</button>
                <button type="button" class="primary-btn fix-gr-bg stu-idc-dl" data-side="back" data-uid="{{ $uid }}">Download Back</button>
            </div>
        </div>
    </div>
</div>
