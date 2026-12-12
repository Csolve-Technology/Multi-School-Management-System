@php
    $layout = $idCardLayout ?? \App\Services\IdCardDesignerService::defaultLayout();
    $catalog = $idCardFieldCatalog ?? \App\Services\IdCardDesignerService::fieldCatalog();
    $visibilityMap = [];
    foreach (['front', 'back'] as $side) {
        foreach (($layout[$side] ?? []) as $el) {
            if (!empty($el['id'])) {
                $visibilityMap[$el['id']] = ($el['visible'] ?? true) !== false;
            }
        }
    }
    $frontFields = array_filter($catalog, fn ($m) => ($m['side'] ?? 'front') === 'front');
    $backFields = array_filter($catalog, fn ($m) => ($m['side'] ?? '') === 'back');
@endphp

@php
    $applicableUsers = isset($id_card) ? (json_decode($id_card->role_id, true) ?: []) : [2];
    $pageLayoutStyle = isset($id_card) ? ($id_card->page_layout_style ?: 'vertical') : 'vertical';
@endphp
@push('css')
<style>
    .basic-id-card-settings { display: none !important; }
    .classic-id-field-toggles { display: none !important; }
    #advancedIdCardDesigner .idc-section-title {
        font-size: 15px;
        font-weight: 600;
        margin-bottom: 6px;
    }
    #advancedIdCardDesigner .idc-section-help {
        color: #6c757d;
        font-size: 12px;
        margin-bottom: 14px;
    }
    #advancedIdCardDesigner .idc-field-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 10px 14px;
    }
    #advancedIdCardDesigner .idc-field-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        border: 1px solid #e5e8ef;
        border-radius: 8px;
        background: #fafbff;
        min-height: 46px;
    }
    #advancedIdCardDesigner .idc-field-item.is-off {
        background: #f5f5f5;
        opacity: .72;
    }
    #advancedIdCardDesigner .idc-field-item .idc-field-label {
        font-size: 13px;
        font-weight: 500;
        color: #222;
        margin: 0;
        line-height: 1.3;
    }
    #advancedIdCardDesigner .idc-field-item .idc-field-meta {
        display: block;
        font-size: 11px;
        color: #889;
        font-weight: 400;
    }
    #advancedIdCardDesigner .idc-side-heading {
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .03em;
        margin: 18px 0 10px;
        color: #415094;
    }
    #advancedIdCardDesigner .idc-save-bar {
        border-top: 1px solid #e5e8ef;
        margin-top: 28px;
        padding-top: 20px;
        text-align: center;
    }
    .idc-preview .idc-el.hidden-el {
        display: none !important;
    }
</style>
@endpush

<div class="white-box mt-0" id="advancedIdCardDesigner">
    <div class="row">
        <div class="col-lg-12 mb-2">
            <h4 class="idc-section-title mb-1">Advanced ID Card Settings</h4>
            <p class="idc-section-help mb-0">
                Configure this school’s ID card here. Field visibility, layout, and uploads save together and apply to preview, print, and downloads.
            </p>
        </div>
    </div>

    <input type="hidden" name="designer_mode" value="1">
    <input type="hidden" name="layout_json" id="layout_json" value='@json($layout)'>
    <input type="hidden" name="page_layout_style" value="{{ $pageLayoutStyle }}">
    <input type="hidden" name="pl_width" id="adv_pl_width" value="{{ $layout['card']['width_mm'] ?? (isset($id_card) ? $id_card->pl_width : 86) }}">
    <input type="hidden" name="pl_height" id="adv_pl_height" value="{{ $layout['card']['height_mm'] ?? (isset($id_card) ? $id_card->pl_height : 54) }}">

    <div class="row mt-20">
        <div class="col-lg-6">
            <div class="primary_input">
                <label class="primary_input_label" for="adv_title">@lang('admin.id_card_title') <span class="text-danger">*</span></label>
                <input class="primary_input_field form-control" type="text" name="title" id="adv_title"
                       value="{{ isset($id_card) ? $id_card->title : old('title') }}" required>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="primary_input">
                <label class="primary_input_label" for="adv_applicable_user">@lang('admin.applicable_user') <span class="text-danger">*</span></label>
                <select class="primary_select form-control" name="applicable_user[]" id="adv_applicable_user" required>
                    <option value="2" {{ in_array(2, $applicableUsers) ? 'selected' : '' }}>@lang('admin.student')</option>
                    <option value="3" {{ in_array(3, $applicableUsers) ? 'selected' : '' }}>@lang('admin.guardian')</option>
                    <option value="0" {{ (!in_array(2, $applicableUsers) && !in_array(3, $applicableUsers)) ? 'selected' : '' }}>@lang('admin.staff')</option>
                </select>
            </div>
        </div>
    </div>

    <div class="row mt-20">
        <div class="col-lg-6">
            <strong>@lang('admin.logo')</strong>
            <div class="d-flex input-right-icon mt-2">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="advLogoName" readonly
                           placeholder="{{ isset($id_card) && $id_card->logo ? getFilePath3($id_card->logo) : 'Upload logo' }}">
                </div>
                <div class="col-auto">
                    <button class="primary-btn-small-input" type="button">
                        <label class="primary-btn small fix-gr-bg" for="adv_logo">Browse</label>
                        <input type="file" class="d-none" name="logo" id="adv_logo" accept="image/*">
                    </button>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <strong>Profile Placeholder</strong>
            <div class="d-flex input-right-icon mt-2">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="advProfileName" readonly
                           placeholder="{{ isset($id_card) && $id_card->profile_image ? getFilePath3($id_card->profile_image) : 'Optional placeholder photo' }}">
                </div>
                <div class="col-auto">
                    <button class="primary-btn-small-input" type="button">
                        <label class="primary-btn small fix-gr-bg" for="adv_profile_image">Browse</label>
                        <input type="file" class="d-none" name="profile_image" id="adv_profile_image" accept="image/*">
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-20">
        <div class="col-lg-6">
            <strong>Front Background</strong>
            <div class="d-flex input-right-icon mt-2">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="frontBgName" readonly
                           placeholder="{{ isset($id_card) && $id_card->background_img ? getFilePath3($id_card->background_img) : 'Upload front background' }}">
                </div>
                <div class="col-auto">
                    <button class="primary-btn-small-input" type="button">
                        <label class="primary-btn small fix-gr-bg" for="background_img_front_extra">Browse</label>
                        <input type="file" class="d-none" name="background_img" id="background_img_front_extra" accept="image/*">
                    </button>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <strong>Back Background</strong>
            <div class="d-flex input-right-icon mt-2">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="backBgName" readonly
                           placeholder="{{ isset($id_card) && $id_card->background_img_back ? getFilePath3($id_card->background_img_back) : 'Upload back background' }}">
                </div>
                <div class="col-auto">
                    <button class="primary-btn-small-input" type="button">
                        <label class="primary-btn small fix-gr-bg" for="background_img_back">Browse</label>
                        <input type="file" class="d-none" name="background_img_back" id="background_img_back" accept="image/*">
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-20">
        <div class="col-lg-6">
            <strong>Official Stamp</strong>
            <div class="d-flex input-right-icon mt-2">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="stampName" readonly
                           placeholder="{{ isset($id_card) && $id_card->stamp_img ? getFilePath3($id_card->stamp_img) : 'Upload stamp' }}">
                </div>
                <div class="col-auto">
                    <button class="primary-btn-small-input" type="button">
                        <label class="primary-btn small fix-gr-bg" for="stamp_img">Browse</label>
                        <input type="file" class="d-none" name="stamp_img" id="stamp_img" accept="image/*">
                    </button>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <strong>Signature</strong>
            <div class="d-flex input-right-icon mt-2">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="signatureDesignerName" readonly
                           placeholder="{{ isset($id_card) && $id_card->signature ? getFilePath3($id_card->signature) : 'Upload signature' }}">
                </div>
                <div class="col-auto">
                    <button class="primary-btn-small-input" type="button">
                        <label class="primary-btn small fix-gr-bg" for="signature_designer">Browse</label>
                        <input type="file" class="d-none" name="signature" id="signature_designer" accept="image/*">
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-30">
        <div class="col-lg-12">
            <h5 class="idc-section-title">Field Visibility</h5>
            <p class="idc-section-help">Turn fields On or Off. Disabled fields hide immediately in the live preview and on the printed/downloaded ID card.</p>

            <div class="idc-side-heading">Front Side</div>
            <div class="idc-field-grid" id="idcFrontFieldToggles">
                @foreach ($frontFields as $fieldId => $meta)
                    @php
                        // DB-backed flags keep column names; layout-only fields use field_vis[] to avoid colliding with file inputs (e.g. signature).
                        $inputName = !empty($meta['db']) ? $meta['db'] : ('field_vis[' . $fieldId . ']');
                        $checked = $visibilityMap[$fieldId] ?? true;
                    @endphp
                    <div class="idc-field-item {{ $checked ? '' : 'is-off' }}" data-field-wrap="{{ $fieldId }}">
                        <div>
                            <p class="idc-field-label">
                                {{ $meta['label'] }}
                                <span class="idc-field-meta">{{ ucfirst($meta['type'] ?? 'field') }}</span>
                            </p>
                        </div>
                        <label class="switch_toggle mb-0" title="Toggle {{ $meta['label'] }}">
                            <input type="hidden" name="{{ $inputName }}" value="0">
                            <input type="checkbox"
                                   class="idc-field-toggle"
                                   name="{{ $inputName }}"
                                   value="1"
                                   data-field="{{ $fieldId }}"
                                   data-db="{{ $meta['db'] ?? '' }}"
                                   {{ $checked ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="idc-side-heading">Back Side</div>
            <div class="idc-field-grid" id="idcBackFieldToggles">
                @foreach ($backFields as $fieldId => $meta)
                    @php
                        $inputName = !empty($meta['db']) ? $meta['db'] : ('field_vis[' . $fieldId . ']');
                        $checked = $visibilityMap[$fieldId] ?? true;
                    @endphp
                    <div class="idc-field-item {{ $checked ? '' : 'is-off' }}" data-field-wrap="{{ $fieldId }}">
                        <div>
                            <p class="idc-field-label">
                                {{ $meta['label'] }}
                                <span class="idc-field-meta">{{ ucfirst($meta['type'] ?? 'field') }}</span>
                            </p>
                        </div>
                        <label class="switch_toggle mb-0" title="Toggle {{ $meta['label'] }}">
                            <input type="hidden" name="{{ $inputName }}" value="0">
                            <input type="checkbox"
                                   class="idc-field-toggle"
                                   name="{{ $inputName }}"
                                   value="1"
                                   data-field="{{ $fieldId }}"
                                   data-db="{{ $meta['db'] ?? '' }}"
                                   {{ $checked ? 'checked' : '' }}>
                            <span class="slider round"></span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row mt-30">
        <div class="col-lg-12">
            <h5 class="idc-section-title">Element Position &amp; Style</h5>
            <p class="idc-section-help">Select an element or click it in the preview, then adjust size, font, and alignment. Drag to reposition.</p>
        </div>
        <div class="col-lg-3">
            <label>Active Side</label>
            <select id="designerSide" class="primary_select form-control">
                <option value="front">Front</option>
                <option value="back">Back</option>
            </select>
        </div>
        <div class="col-lg-3">
            <label>Selected Element</label>
            <select id="designerElement" class="primary_select form-control"></select>
        </div>
        <div class="col-lg-2">
            <label>Font Size</label>
            <input type="number" id="elFontSize" class="primary_input_field" min="6" max="24" value="8">
        </div>
        <div class="col-lg-2">
            <label>Width (mm)</label>
            <input type="number" id="elWidth" class="primary_input_field" min="4" max="90" step="0.5">
        </div>
        <div class="col-lg-2">
            <label>Height (mm)</label>
            <input type="number" id="elHeight" class="primary_input_field" min="3" max="50" step="0.5">
        </div>
    </div>
    <div class="row mt-15">
        <div class="col-lg-3">
            <label>Align</label>
            <select id="elAlign" class="primary_select form-control">
                <option value="left">Left</option>
                <option value="center">Center</option>
                <option value="right">Right</option>
            </select>
        </div>
        <div class="col-lg-9 d-flex align-items-end flex-wrap" style="gap:10px;">
            <button type="button" class="primary-btn small fix-gr-bg" id="moveToOtherSide">Move to Other Side</button>
            <button type="button" class="primary-btn small tr-bg" id="resetLayoutBtn">Reset Layout</button>
        </div>
    </div>

    <div class="idc-save-bar">
        @php
            $advTooltip = userPermission('create-id-card') ? '' : 'You have no permission to add';
        @endphp
        <button class="primary-btn fix-gr-bg submit savaIdCard" type="submit" data-toggle="tooltip" title="{{ $advTooltip }}">
            <span class="ti-check"></span>
            @if (isset($id_card))
                @lang('common.update')
            @else
                @lang('common.save')
            @endif
            @lang('admin.id_card')
        </button>
        <p class="text-muted small mt-2 mb-0">Saves field visibility, layout positions, uploads, and card settings.</p>
    </div>
</div>

@push('script')
<script>
(function () {
    const SCALE = 3.2;
    const defaultLayout = @json(\App\Services\IdCardDesignerService::defaultLayout());
    const catalog = @json($catalog);
    let layout = @json($layout);
    let activeSide = 'front';
    let activeId = null;
    let dragging = null;

    const sample = {
        student_name: 'Lemi Ame Taha',
        admission_no: '234151556',
        class: '10C',
        gender: 'Female',
        student_address: 'Chefe Hara',
        dob: '2008E.C / 2016G.C',
        fan: '2795841285721597',
        blood: 'O+',
        father_name: 'Ame Taha',
        mother_name: 'Mother Name',
        phone_number: '0915444386',
        guardian_name: 'Abdurehman Abdella',
        guardian_phone: '0915444386',
        academic_year: '{{ date('Y') }}/{{ date('Y') + 1 }}',
        school_name: @json(generalSetting()->school_name ?? 'Mechara Secondary School'),
        id_title: 'STUDENT ID',
        website: @json(parse_url(config('app.url'), PHP_URL_HOST) ?: 'mmcityschool.com'),
    };

    const $json = $('#layout_json');
    const $front = $('#previewFront');
    const $back = $('#previewBack');
    const $elSelect = $('#designerElement');
    const frontTabHref = '#idcPreviewFrontTab_live';
    const backTabHref = '#idcPreviewBackTab_live';

    function syncJson() { $json.val(JSON.stringify(layout)); }
    function sideElements(side) { return layout[side] || []; }
    function findEl(side, id) { return sideElements(side).find(e => e.id === id); }
    function findElAny(id) {
        return findEl('front', id) || findEl('back', id);
    }

    function resizePreviewBoxes() {
        const w = (layout.card && layout.card.width_mm) ? layout.card.width_mm : 86;
        const h = (layout.card && layout.card.height_mm) ? layout.card.height_mm : 54;
        $front.add($back).css({ width: (w * SCALE) + 'px', height: (h * SCALE) + 'px' });
    }

    function showPreviewTab(side) {
        if (side === 'back') {
            $('a[href="' + backTabHref + '"]').tab('show');
        } else {
            $('a[href="' + frontTabHref + '"]').tab('show');
        }
    }

    function renderSide(side) {
        const $box = side === 'front' ? $front : $back;
        if (!$box.length) return;
        $box.empty();
        sideElements(side).forEach(el => {
            if (el.visible === false) {
                return;
            }
            const $node = $('<div class="idc-el"></div>');
            $node.attr('data-id', el.id).attr('data-side', side);
            $node.css({
                left: (el.x * SCALE) + 'px',
                top: (el.y * SCALE) + 'px',
                width: (el.w * SCALE) + 'px',
                height: (el.h * SCALE) + 'px',
                fontSize: ((el.fontSize || 8) * (SCALE / 3.2)) + 'px',
                textAlign: el.align || 'left'
            });
            if (activeId === el.id && activeSide === side) $node.addClass('active');

            if (el.type === 'qr' || el.id === 'qr_code') {
                $node.html('<div class="idc-qr-placeholder">QR</div>');
            } else if (el.type === 'image') {
                if (el.style === 'round') $node.addClass('round');
                $node.html('<div class="idc-img-placeholder">' + String(el.id).replace(/_/g, ' ') + '</div>');
            } else if (el.type === 'field') {
                const val = sample[el.field] || 'Sample';
                $node.html('<span class="lbl">' + (el.label || el.field) + ':</span> ' + val);
            } else {
                $node.text(sample[el.id] || el.id);
            }
            $box.append($node);
        });
    }

    function refreshElementSelect() {
        $elSelect.empty();
        sideElements(activeSide).forEach(el => {
            const label = (catalog[el.id] && catalog[el.id].label) ? catalog[el.id].label : el.id;
            $elSelect.append(
                '<option value="' + el.id + '">' + label + (el.visible === false ? ' (off)' : '') + '</option>'
            );
        });
        if (activeId) $elSelect.val(activeId);
        else if (sideElements(activeSide)[0]) {
            activeId = sideElements(activeSide)[0].id;
            $elSelect.val(activeId);
        }
        loadSelectedIntoForm();
    }

    function loadSelectedIntoForm() {
        const el = findEl(activeSide, activeId);
        if (!el) return;
        $('#elFontSize').val(el.fontSize || 8);
        $('#elWidth').val(el.w);
        $('#elHeight').val(el.h);
        $('#elAlign').val(el.align || 'left');
    }

    function syncToggleUi(fieldId, visible) {
        const $wrap = $('[data-field-wrap="' + fieldId + '"]');
        const $cb = $wrap.find('.idc-field-toggle');
        $cb.prop('checked', !!visible);
        $wrap.toggleClass('is-off', !visible);
    }

    function setFieldVisible(fieldId, visible, options) {
        options = options || {};
        const el = findElAny(fieldId);
        if (el) {
            el.visible = !!visible;
            if (!options.skipSideSwitch) {
                const side = (catalog[fieldId] && catalog[fieldId].side) ? catalog[fieldId].side : activeSide;
                if (visible && side !== activeSide) {
                    activeSide = side;
                    $('#designerSide').val(side);
                    showPreviewTab(side);
                }
            }
        }
        if (!options.skipToggleUi) {
            syncToggleUi(fieldId, visible);
        }
        renderAll();
    }

    function renderAll() {
        resizePreviewBoxes();
        renderSide('front');
        renderSide('back');
        refreshElementSelect();
        syncJson();
    }

    // Disable basic Edit ID Card controls so they cannot conflict with advanced inputs.
    $('.basic-id-card-settings').find('input, select, textarea, button').prop('disabled', true);
    $('.classic-id-field-toggles input[type=radio]').prop('disabled', true);

    $('#designerSide').on('change', function () {
        activeSide = $(this).val();
        activeId = (sideElements(activeSide)[0] || {}).id || null;
        showPreviewTab(activeSide);
        renderAll();
    });

    $('a[data-toggle="tab"][href="' + frontTabHref + '"]').on('shown.bs.tab', function () {
        activeSide = 'front';
        $('#designerSide').val('front');
        activeId = (sideElements('front')[0] || {}).id || null;
        refreshElementSelect();
        renderAll();
    });
    $('a[data-toggle="tab"][href="' + backTabHref + '"]').on('shown.bs.tab', function () {
        activeSide = 'back';
        $('#designerSide').val('back');
        activeId = (sideElements('back')[0] || {}).id || null;
        refreshElementSelect();
        renderAll();
    });

    $elSelect.on('change', function () {
        activeId = $(this).val();
        loadSelectedIntoForm();
        renderAll();
    });

    $('#elFontSize,#elWidth,#elHeight,#elAlign').on('change input', function () {
        const el = findEl(activeSide, activeId);
        if (!el) return;
        el.fontSize = parseFloat($('#elFontSize').val()) || 8;
        el.w = parseFloat($('#elWidth').val()) || el.w;
        el.h = parseFloat($('#elHeight').val()) || el.h;
        el.align = $('#elAlign').val();
        renderAll();
    });

    $('#moveToOtherSide').on('click', function () {
        const from = activeSide;
        const to = from === 'front' ? 'back' : 'front';
        const idx = sideElements(from).findIndex(e => e.id === activeId);
        if (idx < 0) return;
        const [el] = layout[from].splice(idx, 1);
        layout[to] = layout[to] || [];
        layout[to].push(el);
        activeSide = to;
        $('#designerSide').val(to);
        showPreviewTab(to);
        renderAll();
    });

    $('#resetLayoutBtn').on('click', function () {
        if (!confirm('Reset layout positions to defaults? Current field On/Off settings will be kept.')) {
            return;
        }
        const visibility = {};
        ['front', 'back'].forEach(side => {
            (layout[side] || []).forEach(el => {
                visibility[el.id] = el.visible !== false;
            });
        });
        layout = JSON.parse(JSON.stringify(defaultLayout));
        ['front', 'back'].forEach(side => {
            (layout[side] || []).forEach(el => {
                if (Object.prototype.hasOwnProperty.call(visibility, el.id)) {
                    el.visible = visibility[el.id];
                }
            });
        });
        activeSide = 'front';
        $('#designerSide').val('front');
        activeId = (layout.front[0] || {}).id || null;
        showPreviewTab('front');
        Object.keys(visibility).forEach(id => syncToggleUi(id, visibility[id]));
        renderAll();
    });

    $(document).on('change', '.idc-field-toggle', function () {
        const fieldId = $(this).data('field');
        const visible = $(this).is(':checked');
        $(this).closest('[data-field-wrap]').toggleClass('is-off', !visible);
        setFieldVisible(fieldId, visible, { skipToggleUi: true });
    });

    $(document).on('mousedown', '.idc-interactive .idc-el', function (e) {
        e.preventDefault();
        const side = $(this).data('side');
        const id = $(this).data('id');
        activeSide = side;
        activeId = id;
        $('#designerSide').val(side);
        refreshElementSelect();
        const el = findEl(side, id);
        dragging = {
            side, id, el,
            startX: e.clientX, startY: e.clientY,
            origX: el.x, origY: el.y
        };
        renderAll();
    });

    $(document).on('mousemove', function (e) {
        if (!dragging) return;
        const dx = (e.clientX - dragging.startX) / SCALE;
        const dy = (e.clientY - dragging.startY) / SCALE;
        dragging.el.x = Math.max(0, +(dragging.origX + dx).toFixed(1));
        dragging.el.y = Math.max(0, +(dragging.origY + dy).toFixed(1));
        renderAll();
    });

    $(document).on('mouseup', function () {
        if (dragging) {
            dragging = null;
            syncJson();
        }
    });

    function previewBg(input, $target, nameField) {
        if (!input) return;
        input.addEventListener('change', function () {
            if (!this.files || !this.files[0]) return;
            const url = URL.createObjectURL(this.files[0]);
            $target.css('background-image', 'url(' + url + ')');
            if (nameField) $(nameField).val(this.files[0].name);
            if (this.id === 'background_img_front_extra') {
                showPreviewTab('front');
            }
            if (this.id === 'background_img_back') {
                showPreviewTab('back');
            }
        });
    }

    previewBg(document.getElementById('background_img_front_extra'), $front, '#frontBgName');
    previewBg(document.getElementById('background_img_back'), $back, '#backBgName');

    const stampInput = document.getElementById('stamp_img');
    if (stampInput) {
        stampInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                $('#stampName').val(this.files[0].name);
                setFieldVisible('stamp', true);
                showPreviewTab('back');
            }
        });
    }
    const sigInput = document.getElementById('signature_designer');
    if (sigInput) {
        sigInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                $('#signatureDesignerName').val(this.files[0].name);
                setFieldVisible('signature', true);
                showPreviewTab('back');
            }
        });
    }
    $('#adv_logo').on('change', function () {
        if (this.files && this.files[0]) $('#advLogoName').val(this.files[0].name);
    });
    $('#adv_profile_image').on('change', function () {
        if (this.files && this.files[0]) $('#advProfileName').val(this.files[0].name);
    });

    $('#adv_title, #title').on('keyup change', function () {
        const val = $('#adv_title').val() || $('#title').val() || '@lang('admin.user_id_card')';
        $('#titleV').text(val);
    });

    $('form').on('submit', function () {
        // Keep basic controls disabled so only advanced fields submit.
        $('.basic-id-card-settings').find('input, select, textarea, button').prop('disabled', true);
        syncJson();
        const card = layout.card || {};
        if (card.width_mm) $('#adv_pl_width').val(card.width_mm);
        if (card.height_mm) $('#adv_pl_height').val(card.height_mm);
        // Unchecked toggles: leave hidden 0 enabled; disable the unchecked checkbox itself.
        $('.idc-field-toggle').each(function () {
            if (!this.checked) {
                $(this).prop('disabled', true);
            }
        });
    });

    renderAll();
})();
</script>
@endpush
