<div class="modal fade admin-query" id="publishExamCodeModal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">@lang('exam.exam_published_summary')</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <p class="mb-1"><strong>@lang('exam.title'):</strong> <span id="pub_exam_title">-</span></p>
                    <p class="mb-1"><strong>@lang('common.class_Sec'):</strong> <span id="pub_exam_class">-</span></p>
                    <p class="mb-1"><strong>@lang('exam.subject'):</strong> <span id="pub_exam_subject">-</span></p>
                    <p class="mb-1"><strong>@lang('exam.exam_date'):</strong> <span id="pub_exam_date">-</span></p>
                    <p class="mb-1"><strong>@lang('exam.time'):</strong> <span id="pub_exam_time">-</span></p>
                    <p class="mb-1"><strong>@lang('exam.questions_count'):</strong> <span id="pub_exam_questions">-</span></p>
                    <p class="mb-0"><strong>@lang('exam.passing_percentage'):</strong> <span id="pub_exam_percentage">-</span>%</p>
                </div>
                <div class="text-center border rounded p-3 bg-light">
                    <p class="mb-2 text-uppercase small text-muted">@lang('exam.exam_code')</p>
                    <div class="d-flex justify-content-center align-items-center flex-wrap" style="gap:10px;">
                        <span id="pub_exam_code" class="font-weight-bold" style="font-size:28px; letter-spacing:4px;">------</span>
                        <button type="button" class="primary-btn small fix-gr-bg" id="copyExamCodeBtn">
                            <i class="fa fa-copy"></i> @lang('exam.exam_code_copy')
                        </button>
                    </div>
                    <p class="mt-3 mb-0 text-muted">@lang('exam.exam_code_share_hint')</p>
                </div>
                <div class="text-center border rounded p-3 bg-light mt-3">
                    <p class="mb-2 text-uppercase small text-muted">@lang('exam.exam_share_link')</p>
                    <div class="d-flex justify-content-center align-items-center flex-wrap" style="gap:10px;">
                        <input type="text" id="pub_exam_link" class="primary_input_field" readonly style="max-width: 360px;">
                        <button type="button" class="primary-btn small fix-gr-bg copy-online-exam-link-btn" id="copyExamLinkBtn">
                            <i class="fa fa-copy"></i> @lang('exam.exam_share_link_copy')
                        </button>
                    </div>
                    <p class="mt-3 mb-0 text-muted">@lang('exam.exam_share_link_hint')</p>
                </div>
                <div class="mt-40 text-center">
                    <button type="button" class="primary-btn fix-gr-bg" data-dismiss="modal">@lang('common.close')</button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
    if (typeof window.fillPublishExamModal !== 'function') {
        window.fillPublishExamModal = function (exam) {
            $('#pub_exam_title').text(exam.title || '-');
            $('#pub_exam_class').text(exam.class_section || '-');
            $('#pub_exam_subject').text(exam.subject || '-');
            $('#pub_exam_date').text(exam.date || '-');
            $('#pub_exam_time').text(exam.time || '-');
            $('#pub_exam_questions').text(exam.question_count != null ? exam.question_count : '-');
            $('#pub_exam_percentage').text(exam.percentage != null ? exam.percentage : '-');
            $('#pub_exam_code').text(exam.exam_code || '------');
            $('#pub_exam_link').val(exam.share_link || '');
            $('#copyExamLinkBtn').attr('data-link', exam.share_link || '');
            $('#publishExamCodeModal').modal('show');
        };

        $(document).on('click', '.publish-online-exam-btn', function (e) {
            e.preventDefault();
            var url = $(this).data('url');
            var $btn = $(this);
            $btn.addClass('disabled').css('pointer-events', 'none');

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function (res) {
                    if (res.success && res.exam) {
                        window.fillPublishExamModal(res.exam);
                        if ($.fn.DataTable && $('.data-table').length && $('.data-table').DataTable().clearPipeline) {
                            $('.data-table').DataTable().clearPipeline().ajax.reload(null, false);
                        } else if (res.exam && res.exam.status == 1) {
                            // Manage-question page: refresh so Publish becomes View Code.
                            setTimeout(function () { window.location.reload(); }, 800);
                        }
                    } else {
                        toastr.error(res.message || 'Operation Failed');
                    }
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Operation Failed';
                    toastr.error(msg);
                },
                complete: function () {
                    $btn.removeClass('disabled').css('pointer-events', '');
                }
            });
        });

        $(document).on('click', '.view-online-exam-code-btn', function (e) {
            e.preventDefault();
            $.ajax({
                url: $(this).data('url'),
                type: 'GET',
                success: function (res) {
                    if (res.success && res.exam) {
                        window.fillPublishExamModal(res.exam);
                    } else {
                        toastr.error(res.message || 'Operation Failed');
                    }
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Operation Failed';
                    toastr.error(msg);
                }
            });
        });

        $(document).on('click', '.copy-online-exam-link-btn', function () {
            var link = ($(this).data('link') || $('#pub_exam_link').val() || '').trim();
            if (!link) {
                return;
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link).then(function () {
                    toastr.success("@lang('exam.exam_share_link_copied')");
                });
            } else {
                var $tmp = $('<input>');
                $('body').append($tmp);
                $tmp.val(link).select();
                document.execCommand('copy');
                $tmp.remove();
                toastr.success("@lang('exam.exam_share_link_copied')");
            }
        });

        $(document).on('click', '#copyExamCodeBtn', function () {
            var code = ($('#pub_exam_code').text() || '').trim();
            if (!code || code === '------') {
                return;
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(code).then(function () {
                    toastr.success("@lang('exam.exam_code_copied')");
                });
            } else {
                var $tmp = $('<input>');
                $('body').append($tmp);
                $tmp.val(code).select();
                document.execCommand('copy');
                $tmp.remove();
                toastr.success("@lang('exam.exam_code_copied')");
            }
        });
    }
</script>
@endpush
