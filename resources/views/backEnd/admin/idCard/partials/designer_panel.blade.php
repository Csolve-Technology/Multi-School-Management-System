@php
    $layout = $idCardLayout ?? \App\Services\IdCardDesignerService::defaultLayout();
    $catalog = $idCardFieldCatalog ?? \App\Services\IdCardDesignerService::fieldCatalog();
@endphp

<div class="white-box mt-20" id="advancedIdCardDesigner">
    <div class="row">
        <div class="col-lg-12 mb-3">
            <h4 class="mb-2">Advanced ID Card Designer</h4>
            <p class="text-muted mb-0">Drag elements to reposition. Move fields between Front and Back. Settings apply only to this school.</p>
        </div>
    </div>

    <input type="hidden" name="designer_mode" value="1">
    <input type="hidden" name="layout_json" id="layout_json" value='@json($layout)'>

    <div class="row mt-20">
        <div class="col-lg-6">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>Front Design Upload</strong>
            </div>
            <div class="d-flex input-right-icon">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="frontBgName" readonly
                           placeholder="{{ isset($id_card) && $id_card->background_img ? getFilePath3($id_card->background_img) : 'Front background image' }}">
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
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>Back Design Upload</strong>
            </div>
            <div class="d-flex input-right-icon">
                <div class="primary_input flex-grow-1">
                    <input class="primary_input_field" type="text" id="backBgName" readonly
                           placeholder="{{ isset($id_card) && $id_card->background_img_back ? getFilePath3($id_card->background_img_back) : 'Back background image' }}">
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
                    <input class="primary_input_field" type="text" readonly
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
                    <input class="primary_input_field" type="text" readonly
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

    <div class="row mt-25">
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
        <div class="col-lg-9 d-flex align-items-end" style="gap:10px;">
            <button type="button" class="primary-btn small fix-gr-bg" id="moveToOtherSide">Move to Other Side</button>
            <button type="button" class="primary-btn small tr-bg" id="toggleElementVisible">Show / Hide</button>
            <button type="button" class="primary-btn small fix-gr-bg" id="resetLayoutBtn">Reset Layout</button>
        </div>
    </div>

    <div class="row mt-20">
        <div class="col-lg-12">
            <div class="row">
                @foreach(['fan'=>'FAN (National ID)','gender'=>'Gender','guardian_name'=>'Guardian Name','guardian_phone'=>'Guardian Phone','academic_year'=>'Academic Year','qr_code'=>'QR Code'] as $key=>$label)
                    <div class="col-lg-2 col-md-4 mb-2">
                        <input type="hidden" name="{{ $key }}" value="0">
                        <label class="switch_toggle">
                            <input type="checkbox" name="{{ $key }}" value="1"
                                {{ !isset($id_card) || (string)($id_card->$key ?? '1') === '1' ? 'checked' : '' }}>
                            <span>{{ $label }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
(function () {
    const SCALE = 3.2;
    const defaultLayout = @json(\App\Services\IdCardDesignerService::defaultLayout());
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
            if (el.visible === false) $node.addClass('hidden-el');
            if (activeId === el.id && activeSide === side) $node.addClass('active');

            if (el.type === 'qr' || el.id === 'qr_code') {
                $node.html('<div class="idc-qr-placeholder">QR</div>');
            } else if (el.type === 'image') {
                if (el.style === 'round') $node.addClass('round');
                $node.html('<div class="idc-img-placeholder">' + el.id.replace(/_/g, ' ') + '</div>');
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
            $elSelect.append('<option value="' + el.id + '">' + el.id + (el.visible === false ? ' (hidden)' : '') + '</option>');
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

    function renderAll() {
        resizePreviewBoxes();
        renderSide('front');
        renderSide('back');
        refreshElementSelect();
        syncJson();
    }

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

    $('#toggleElementVisible').on('click', function () {
        const el = findEl(activeSide, activeId);
        if (!el) return;
        el.visible = el.visible === false ? true : false;
        renderAll();
    });

    $('#resetLayoutBtn').on('click', function () {
        layout = JSON.parse(JSON.stringify(defaultLayout));
        activeSide = 'front';
        $('#designerSide').val('front');
        activeId = layout.front[0].id;
        showPreviewTab('front');
        renderAll();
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
        input.addEventListener('change', function () {
            if (!this.files || !this.files[0]) return;
            const url = URL.createObjectURL(this.files[0]);
            $target.css('background-image', 'url(' + url + ')');
            if (nameField) $(nameField).val(this.files[0].name);
            if (this.id === 'background_img_front_extra') {
                const classic = document.getElementById('document_file_5');
                if (classic) {
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(this.files[0]);
                        classic.files = dt.files;
                        $('#placeholderFileFiveName').val(this.files[0].name);
                    } catch (err) {}
                }
            }
        });
    }

    const frontInput = document.getElementById('background_img_front_extra');
    const backInput = document.getElementById('background_img_back');
    if (frontInput) previewBg(frontInput, $front, '#frontBgName');
    if (backInput) previewBg(backInput, $back, '#backBgName');

    $('#title').on('keyup change', function () {
        $('#titleV').text($(this).val() || '@lang('admin.user_id_card')');
    });

    $('form').on('submit', function () { syncJson(); });

    renderAll();
})();
</script>
@endpush
