@php
    // Keep this tab light: one template lookup + in-memory layout/values (no remote calls).
    if (!$student_detail->relationLoaded('parents')) {
        $student_detail->loadMissing(['parents', 'gender', 'bloodGroup', 'studentRecords.class', 'studentRecords.section']);
    }
    $idCardTemplate = \App\Services\IdCardDesignerService::resolveStudentCard($student_detail->school_id ?? null);
    $idCardLayout = $idCardTemplate
        ? \App\Services\IdCardDesignerService::layoutForPreview($idCardTemplate)
        : \App\Services\IdCardDesignerService::defaultLayout();
    $idCardValues = \App\Services\IdCardDesignerService::resolveStudentValues($student_detail, $idCardTemplate);
    $idCardUid = 'detail' . $student_detail->id;
@endphp

<div role="tabpanel" class="tab-pane fade" id="studentIdCard">
    <div class="pt-10">
        @if (!$idCardTemplate)
            <div class="stu-idc-empty">
                <p class="mb-2">No active student ID card template was found for this school.</p>
                <p class="mb-0 text-muted">Create one under Admin &rarr; Student ID Card, then return here to preview and download.</p>
            </div>
        @else
            <p class="text-muted mb-15 small">
                Template: <strong>{{ $idCardTemplate->title }}</strong>
                @if ((int) ($idCardTemplate->designer_mode ?? 0) === 1)
                    <span class="badge badge-primary ml-1">Advanced Designer</span>
                @endif
            </p>
            @include('backEnd.admin.idCard.partials.student_card_sides', [
                'student' => $student_detail,
                'id_card' => $idCardTemplate,
                'layout' => $idCardLayout,
                'values' => $idCardValues,
                'previewScale' => 2.6,
                'previewUid' => $idCardUid,
            ])
        @endif
    </div>
</div>

@push('script')
{{-- QR + download libs load on demand so the student-view page stays responsive --}}
<script>
(function () {
    if (window.__stuIdCardDownloadBound) {
        return;
    }
    window.__stuIdCardDownloadBound = true;

    var EXPORT_SCALE = 2;
    var IMAGE_WAIT_MS = 2200;
    var busy = false;
    var qrReady = false;
    var libsPromise = null;

    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            var existing = document.querySelector('script[data-stu-idc="' + src + '"]');
            if (existing) {
                if (existing.getAttribute('data-loaded') === '1') {
                    resolve();
                    return;
                }
                existing.addEventListener('load', function () { resolve(); }, { once: true });
                existing.addEventListener('error', function () { reject(new Error('Failed: ' + src)); }, { once: true });
                return;
            }
            var s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.setAttribute('data-stu-idc', src);
            s.onload = function () {
                s.setAttribute('data-loaded', '1');
                resolve();
            };
            s.onerror = function () { reject(new Error('Failed: ' + src)); };
            document.head.appendChild(s);
        });
    }

    function ensureQrLib() {
        if (typeof QRCode !== 'undefined') {
            return Promise.resolve();
        }
        return loadScript(@json(asset('public/backEnd/js/qrcode.min.js')));
    }

    function ensureDownloadLibs() {
        if (libsPromise) {
            return libsPromise;
        }
        libsPromise = Promise.all([
            (typeof html2canvas !== 'undefined')
                ? Promise.resolve()
                : loadScript(@json(asset('public/backEnd/js/pdf/html2canvas.min.js'))),
            (typeof JSZip !== 'undefined')
                ? Promise.resolve()
                : loadScript(@json(asset('public/backEnd/vendors/js/jszip.min.js')))
        ]);
        return libsPromise;
    }

    function paintQrBoxes(root) {
        if (!root || typeof QRCode === 'undefined') {
            return;
        }
        var boxes = root.querySelectorAll('.stu-idc-qr');
        Array.prototype.forEach.call(boxes, function (box) {
            var url = box.getAttribute('data-qr-url');
            if (!url) {
                return;
            }
            // Skip while hidden (0-size); will paint again when tab/modal is shown.
            var cw = box.clientWidth || 0;
            var ch = box.clientHeight || 0;
            if (cw < 24 || ch < 24) {
                return;
            }
            var size = Math.max(48, Math.min(cw, ch));
            var paintedSize = parseInt(box.getAttribute('data-qr-size') || '0', 10);
            if (box.getAttribute('data-qr-painted') === '1' && Math.abs(paintedSize - size) < 8) {
                return;
            }
            box.innerHTML = '';
            try {
                new QRCode(box, {
                    text: url,
                    width: size,
                    height: size,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });
                box.setAttribute('data-qr-painted', '1');
                box.setAttribute('data-qr-size', String(size));
            } catch (err) {
                console.warn('QR paint failed', err);
                var img = document.createElement('img');
                img.alt = 'QR';
                img.decoding = 'async';
                img.src = @json(route('id-card-qr', ['student' => $student_detail->id])) + '?size=' + size;
                box.appendChild(img);
                box.setAttribute('data-qr-painted', '1');
                box.setAttribute('data-qr-size', String(size));
            }
        });
        qrReady = true;
    }

    function paintAllVisibleQr() {
        ensureQrLib().then(function () {
            paintQrBoxes(document.getElementById('studentIdCard'));
            document.querySelectorAll('.stu-idc-modal.show, .modal.show .stu-idc-modal').forEach(function (m) {
                paintQrBoxes(m);
            });
            document.querySelectorAll('.stu-idc-modal').forEach(function (m) {
                paintQrBoxes(m);
            });
        }).catch(function (err) {
            console.warn(err);
        });
    }

    // Paint QR when the ID Card tab becomes visible (hidden tabs have 0-size boxes).
    $('a[href="#studentIdCard"][data-toggle="tab"]').on('shown.bs.tab', function () {
        setTimeout(paintAllVisibleQr, 40);
    });
    $('#studentIdCard').on('shown.bs.tab', function () {
        setTimeout(paintAllVisibleQr, 40);
    });
    $(document).on('shown.bs.modal', '.stu-idc-modal', function () {
        var modal = this;
        ensureQrLib().then(function () {
            paintQrBoxes(modal);
        });
    });

    // If tab already active (deep link / refresh), paint soon.
    if (document.getElementById('studentIdCard') && document.getElementById('studentIdCard').classList.contains('active')) {
        setTimeout(paintAllVisibleQr, 80);
    }

    function rootFor(uid) {
        return document.getElementById('stuIdCardRoot_' + uid);
    }

    function cardEl(uid, side) {
        return document.getElementById('stuIdCard_' + side + '_' + uid);
    }

    function fileBase(uid) {
        var root = rootFor(uid);
        var name = (root && root.getAttribute('data-student-name')) || 'student';
        var adm = (root && root.getAttribute('data-admission')) || uid;
        return 'ID_Card_' + name + '_' + adm;
    }

    function waitForImages(el) {
        var imgs = Array.prototype.slice.call(el.querySelectorAll('img'));
        if (!imgs.length) {
            return Promise.resolve();
        }
        return Promise.race([
            Promise.all(imgs.map(function (img) {
                if (img.complete && img.naturalWidth > 0) {
                    return Promise.resolve();
                }
                return new Promise(function (resolve) {
                    var done = function () { resolve(); };
                    img.addEventListener('load', done, { once: true });
                    img.addEventListener('error', done, { once: true });
                });
            })),
            new Promise(function (resolve) { setTimeout(resolve, IMAGE_WAIT_MS); })
        ]);
    }

    function yieldUi() {
        return new Promise(function (resolve) {
            setTimeout(resolve, 30);
        });
    }

    function captureSide(uid, side) {
        var el = cardEl(uid, side);
        if (!el) {
            return Promise.reject(new Error('Card side not found'));
        }

        return ensureQrLib().then(function () {
            paintQrBoxes(rootFor(uid));
            return waitForImages(el);
        }).then(yieldUi).then(function () {
            return html2canvas(el, {
                scale: EXPORT_SCALE,
                useCORS: false,
                allowTaint: true,
                backgroundColor: '#ffffff',
                logging: false,
                imageTimeout: IMAGE_WAIT_MS,
                removeContainer: true,
                foreignObjectRendering: false,
                onclone: function (doc, cloned) {
                    try {
                        var style = window.getComputedStyle(el);
                        var bg = style.backgroundImage;
                        if (bg && bg !== 'none') {
                            var match = bg.match(/url\(["']?(.*?)["']?\)/i);
                            if (match && match[1]) {
                                cloned.style.backgroundImage = 'none';
                                var img = doc.createElement('img');
                                img.src = match[1];
                                img.alt = '';
                                img.style.cssText = 'position:absolute;left:0;top:0;width:100%;height:100%;object-fit:fill;z-index:0;pointer-events:none;';
                                cloned.insertBefore(img, cloned.firstChild);
                                Array.prototype.forEach.call(cloned.querySelectorAll('.el'), function (node) {
                                    node.style.zIndex = '1';
                                });
                            }
                        }
                        Array.prototype.forEach.call(cloned.querySelectorAll('img'), function (imgNode) {
                            imgNode.removeAttribute('crossorigin');
                        });
                    } catch (err) {}
                }
            });
        }).then(function (canvas) {
            return new Promise(function (resolve, reject) {
                if (!canvas) {
                    reject(new Error('Canvas capture failed'));
                    return;
                }
                if (canvas.toBlob) {
                    canvas.toBlob(function (blob) {
                        if (!blob) {
                            try {
                                var dataUrl = canvas.toDataURL('image/png');
                                var parts = dataUrl.split(',');
                                var bin = atob(parts[1] || '');
                                var arr = new Uint8Array(bin.length);
                                for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
                                resolve(new Blob([arr], { type: 'image/png' }));
                            } catch (e) {
                                reject(e);
                            }
                            return;
                        }
                        resolve(blob);
                    }, 'image/png');
                } else {
                    reject(new Error('toBlob unsupported'));
                }
            });
        });
    }

    function downloadBlob(blob, filename) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () {
            URL.revokeObjectURL(url);
            a.remove();
        }, 800);
    }

    function setBusy(btn, isBusy) {
        busy = !!isBusy;
        if (!btn) return;
        btn.disabled = !!isBusy;
        if (isBusy) {
            btn.setAttribute('data-label', btn.textContent.trim());
            btn.textContent = 'Preparing…';
        } else if (btn.getAttribute('data-label')) {
            btn.textContent = btn.getAttribute('data-label');
        }
    }

    document.addEventListener('click', function (e) {
        var single = e.target.closest('.stu-idc-dl');
        var both = e.target.closest('.stu-idc-dl-both');
        if (!single && !both) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();

        if (busy) {
            return;
        }

        var btn = single || both;
        setBusy(btn, true);

        ensureDownloadLibs().then(function () {
            if (typeof html2canvas === 'undefined') {
                throw new Error('html2canvas missing');
            }
            if (single) {
                var uid = single.getAttribute('data-uid');
                var side = single.getAttribute('data-side');
                return captureSide(uid, side).then(function (blob) {
                    downloadBlob(blob, fileBase(uid) + '_' + side + '.png');
                });
            }

            if (typeof JSZip === 'undefined') {
                throw new Error('JSZip missing');
            }
            var buid = both.getAttribute('data-uid');
            var frontBlob = null;
            return captureSide(buid, 'front')
                .then(function (blob) {
                    frontBlob = blob;
                    return yieldUi().then(function () { return captureSide(buid, 'back'); });
                })
                .then(function (backBlob) {
                    var zip = new JSZip();
                    var base = fileBase(buid);
                    zip.file(base + '_front.png', frontBlob);
                    zip.file(base + '_back.png', backBlob);
                    return zip.generateAsync({
                        type: 'blob',
                        compression: 'STORE'
                    });
                })
                .then(function (zipBlob) {
                    downloadBlob(zipBlob, fileBase(buid) + '_both.zip');
                });
        }).catch(function (err) {
            console.error(err);
            alert('Could not export the ID card. Please try again.');
        }).finally(function () {
            setBusy(btn, false);
        });
    });
})();
</script>
@endpush
