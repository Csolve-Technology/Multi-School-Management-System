@push('script')
<script>
(function (window, $) {
    if (window.exportServerSideDataTable) {
        return;
    }

    function stripHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }
        if (typeof value !== 'string') {
            value = String(value);
        }
        if (value.indexOf('<') === -1) {
            return value;
        }
        var tmp = document.createElement('div');
        tmp.innerHTML = value;
        return (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
    }

    function nestedValue(row, src) {
        if (!row || src === null || src === undefined || src === '') {
            return '';
        }
        if (typeof src === 'function') {
            try {
                return src(row, 'display', row);
            } catch (e) {
                return '';
            }
        }
        if (typeof src !== 'string') {
            return '';
        }
        var parts = src.split('.');
        var cur = row;
        for (var i = 0; i < parts.length; i++) {
            if (cur === null || cur === undefined) {
                return '';
            }
            cur = cur[parts[i]];
        }
        return cur === null || cur === undefined ? '' : cur;
    }

    function shouldSkipColumn(dt, idx) {
        var col = dt.settings()[0].aoColumns[idx] || {};
        var header = $(dt.column(idx).header());
        var name = String(col.name || col.data || '').toLowerCase();
        var title = header.text().trim().toLowerCase();
        if (header.hasClass('not-export-col')) {
            return true;
        }
        if (name === 'action' || title === 'action' || title.indexOf('action') !== -1) {
            return true;
        }
        return false;
    }

    function columnKind(dt, idx) {
        var col = dt.settings()[0].aoColumns[idx] || {};
        var name = String(col.name || col.data || '').toLowerCase();
        var title = $(dt.column(idx).header()).text().trim().toLowerCase();
        if (name === 'switch' || col.data === 'switch' || title === 'status') {
            return 'status';
        }
        return 'text';
    }

    function collectExportColumns(dt) {
        var cols = [];
        dt.columns(':visible').every(function (idx) {
            if (shouldSkipColumn(dt, idx)) {
                return;
            }
            var col = dt.settings()[0].aoColumns[idx] || {};
            cols.push({
                header: $(dt.column(idx).header()).text().trim(),
                src: col.data !== undefined ? col.data : col.mData,
                kind: columnKind(dt, idx)
            });
        });
        return cols;
    }

    function cellValue(row, col) {
        var raw = nestedValue(row, col.src);
        if (col.kind === 'status') {
            var html = String(raw || '');
            if (/checked/i.test(html)) {
                return 'Active';
            }
            if (html === '' || html === '0' || html === '1') {
                return html === '1' ? 'Active' : 'Inactive';
            }
            return /inactive|disabled/i.test(html) ? 'Inactive' : (stripHtml(html) || 'Inactive');
        }
        return stripHtml(raw);
    }

    function buttonExtend(format) {
        if (format === 'copy') return 'copyHtml5';
        if (format === 'excel') return 'excelHtml5';
        if (format === 'csv') return 'csvHtml5';
        if (format === 'pdf') return 'pdfHtml5';
        if (format === 'print') return 'print';
        return format;
    }

    function resolveAjaxUrl(dt, config) {
        if (config && typeof config.exportUrl === 'string' && config.exportUrl) {
            return config.exportUrl;
        }
        if (typeof window.dtExportAllUrl === 'string' && window.dtExportAllUrl) {
            return window.dtExportAllUrl;
        }
        var settings = {};
        try {
            settings = dt.settings()[0] || {};
        } catch (e) {}
        var ajax = settings.ajax;
        if (typeof ajax === 'string' && ajax) {
            return ajax;
        }
        if (ajax && typeof ajax === 'object' && typeof ajax.url === 'string' && ajax.url) {
            return ajax.url;
        }
        if (typeof settings.sAjaxSource === 'string' && settings.sAjaxSource) {
            return settings.sAjaxSource;
        }
        try {
            var raw = dt.ajax.url();
            if (typeof raw === 'string' && raw) {
                return raw;
            }
        } catch (err2) {}
        return '';
    }

    window.exportServerSideDataTable = function (e, dt, button, config, format) {
        var $btn = $(button);
        var originalHtml = $btn.html();
        $btn.addClass('disabled').css('pointer-events', 'none').html('<i class="fa fa-spinner fa-spin"></i>');

        var params = {};
        try {
            params = $.extend(true, {}, dt.ajax.params() || {});
        } catch (err) {
            params = {};
        }
        if (config && typeof config.exportData === 'function') {
            try {
                var extra = config.exportData(params) || {};
                params = $.extend(true, params, extra);
            } catch (errExtra) {}
        } else if (config && $.isPlainObject(config.exportData)) {
            params = $.extend(true, params, config.exportData);
        }
        params.start = 0;
        params.length = -1;
        params.export_all = 1;

        var url = resolveAjaxUrl(dt, config);
        if (!url) {
            $btn.removeClass('disabled').css('pointer-events', '').html(originalHtml);
            alert('Could not export all records. Please try again.');
            return;
        }

        $.ajax({
            url: url,
            type: 'GET',
            data: params,
            dataType: 'json',
            timeout: 180000
        }).done(function (json) {
            var rows = (json && json.data) ? json.data : [];
            var cols = collectExportColumns(dt);
            var $wrap = $('<div class="dt-export-all-wrap" style="position:fixed;left:-10000px;top:0;width:1px;height:1px;overflow:hidden;"></div>');
            var $table = $('<table class="dt-export-all-table"></table>');
            var $headRow = $('<tr></tr>');
            cols.forEach(function (col) {
                $headRow.append($('<th></th>').text(col.header));
            });
            $table.append($('<thead></thead>').append($headRow));
            var $tbody = $('<tbody></tbody>');
            rows.forEach(function (row) {
                var $tr = $('<tr></tr>');
                cols.forEach(function (col) {
                    $tr.append($('<td></td>').text(cellValue(row, col)));
                });
                $tbody.append($tr);
            });
            $table.append($tbody);
            $wrap.append($table);
            $('body').append($wrap);

            var exportButtons = [{
                extend: buttonExtend(format),
                title: config.title || document.title,
                filename: config.filename,
                exportOptions: { columns: ':visible' },
                orientation: config.orientation || 'landscape',
                pageSize: config.pageSize || 'A4',
                customize: config.customize,
                messageTop: config.messageTop,
                messageBottom: config.messageBottom,
                header: config.header !== false
            }];

            var exportDt = $table.DataTable({
                paging: false,
                searching: false,
                info: false,
                ordering: false,
                dom: 'B',
                buttons: exportButtons
            });

            exportDt.button(0).trigger();

            var cleanupDelay = (format === 'print' || format === 'copy') ? 2500 : 1200;
            setTimeout(function () {
                try { exportDt.destroy(true); } catch (e1) {}
                $wrap.remove();
            }, cleanupDelay);
        }).fail(function () {
            alert('Could not export all records. Please try again.');
        }).always(function () {
            $btn.removeClass('disabled').css('pointer-events', '').html(originalHtml);
        });
    };
})(window, jQuery);
</script>
@endpush
