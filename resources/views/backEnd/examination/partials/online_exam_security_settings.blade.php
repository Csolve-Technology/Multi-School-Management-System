@php
    $securityExam = $online_exam ?? null;
    $securityEnabled = old('security_settings_present')
        ? (bool) old('security_enabled')
        : (!$securityExam || (int) ($securityExam->security_enabled ?? 1) === 1);
    $securityMax = old('security_max_violations', $securityExam->security_max_violations ?? 3);
    $securityAction = old('security_violation_action', $securityExam->security_violation_action ?? 'submit');
    if (!in_array($securityAction, ['submit', 'lock'], true)) {
        $securityAction = 'submit';
    }
    $countTab = old('security_settings_present')
        ? (bool) old('security_count_tab_hidden')
        : (!$securityExam || (int) ($securityExam->security_count_tab_hidden ?? 1) === 1);
    $countFocus = old('security_settings_present')
        ? (bool) old('security_count_focus_lost')
        : (!$securityExam || (int) ($securityExam->security_count_focus_lost ?? 1) === 1);
    $countCopy = old('security_settings_present')
        ? (bool) old('security_count_copy_paste')
        : (!$securityExam || (int) ($securityExam->security_count_copy_paste ?? 1) === 1);
    $graceSeconds = old('security_focus_grace_seconds', $securityExam->security_focus_grace_seconds ?? \App\SmOnlineExam::SECURITY_FOCUS_GRACE_SECONDS);
    $blockClipboard = old('security_settings_present')
        ? (bool) old('security_block_clipboard')
        : (!$securityExam || (int) ($securityExam->security_block_clipboard ?? 1) === 1);
    $blockSelection = old('security_settings_present')
        ? (bool) old('security_block_selection')
        : (!$securityExam || (int) ($securityExam->security_block_selection ?? 1) === 1);
    $shuffleEnabled = old('security_settings_present')
        ? (bool) old('shuffle_enabled')
        : (!$securityExam || (int) ($securityExam->shuffle_enabled ?? 1) === 1);
    $shuffleTimes = old('shuffle_times', $securityExam->shuffle_times ?? 4);
@endphp
<style>
    .online-exam-security-panel {
        margin-top: 22px;
        padding: 16px 14px 8px;
        border: 1px solid #e6e8f0;
        border-radius: 10px;
        background: #fbfcff;
    }
    .online-exam-security-panel h4 {
        margin: 0 0 6px;
        font-size: 16px;
        line-height: 1.3;
        color: #415094;
    }
    .online-exam-security-hint {
        margin: 0 0 14px;
        color: #828bb2;
        font-size: 12px;
        line-height: 1.45;
    }
    .online-exam-security-group {
        margin: 0 0 12px;
        padding: 12px;
        border: 1px solid #eceef4;
        border-radius: 8px;
        background: #fff;
    }
    .online-exam-security-group h5 {
        margin: 0 0 10px;
        font-size: 12px;
        line-height: 1.3;
        letter-spacing: .03em;
        text-transform: uppercase;
        color: #828bb2;
        font-weight: 600;
    }
    .online-exam-security-check {
        display: block;
        margin: 0 0 10px;
    }
    .online-exam-security-check:last-child {
        margin-bottom: 0;
    }
    .online-exam-security-panel .common-checkbox ~ label {
        display: block !important;
        position: relative !important;
        margin: 0 !important;
        padding: 2px 0 2px 32px !important;
        min-height: 22px;
        line-height: 1.4 !important;
        color: #415094;
        font-size: 13px;
        font-weight: 400;
        text-transform: none;
        white-space: normal !important;
    }
    .online-exam-security-panel .common-checkbox ~ label::before,
    .online-exam-security-panel .common-checkbox ~ label::after {
        left: 0 !important;
        top: 4px !important;
        transform: none !important;
    }
    .online-exam-security-fields {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 12px;
        margin-bottom: 12px;
    }
    .online-exam-security-field {
        min-width: 0;
    }
    .online-exam-security-field .primary_input_label {
        display: block;
        margin-bottom: 6px;
        line-height: 1.35;
        text-transform: none;
        white-space: normal;
    }
    .online-exam-security-field .primary_input_field {
        width: 100%;
        height: 42px;
        border-radius: 8px;
        padding-left: 14px;
    }
    .online-exam-security-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 8px;
    }
    .online-exam-security-action {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin: 0;
        padding: 10px 12px;
        border: 1px solid #e6e8f0;
        border-radius: 8px;
        background: #fff;
        cursor: pointer;
    }
    .online-exam-security-action input {
        margin-top: 3px;
        flex: 0 0 auto;
    }
    .online-exam-security-action strong {
        display: block;
        color: #415094;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.35;
    }
    .online-exam-security-action small {
        display: block;
        margin-top: 3px;
        color: #828bb2;
        font-size: 12px;
        font-weight: 400;
        line-height: 1.4;
    }
    .online-exam-security-action:has(input:checked) {
        border-color: #7c32ff;
        background: #f7f4ff;
    }
</style>
<input type="hidden" name="security_settings_present" value="1">
<div class="online-exam-security-panel">
    <h4>@lang('exam.exam_security')</h4>
    <p class="online-exam-security-hint">@lang('exam.exam_security_hint')</p>

    <div class="online-exam-security-check">
        <input type="checkbox" id="security_enabled" class="common-checkbox" name="security_enabled" value="1" {{ $securityEnabled ? 'checked' : '' }}>
        <label for="security_enabled">@lang('exam.security_enabled')</label>
    </div>

    <div id="online-exam-security-rules">
        <div class="online-exam-security-group">
            <h5>@lang('exam.security_group_limit')</h5>
            <div class="online-exam-security-fields">
                <div class="online-exam-security-field">
                    <label class="primary_input_label" for="security_max_violations">@lang('exam.security_max_violations')</label>
                    <input class="primary_input_field form-control{{ $errors->has('security_max_violations') ? ' is-invalid' : '' }}"
                        type="number" min="1" max="20" name="security_max_violations" id="security_max_violations"
                        value="{{ $securityMax }}">
                    @if ($errors->has('security_max_violations'))
                        <span class="text-danger">{{ $errors->first('security_max_violations') }}</span>
                    @endif
                </div>
            </div>
            <div class="online-exam-security-field">
                <span class="primary_input_label">@lang('exam.security_violation_action')</span>
                <div class="online-exam-security-actions" role="radiogroup" aria-label="@lang('exam.security_violation_action')">
                    <label class="online-exam-security-action" for="security_violation_action_submit">
                        <input type="radio" name="security_violation_action" id="security_violation_action_submit" value="submit" {{ $securityAction === 'submit' ? 'checked' : '' }}>
                        <span>
                            <strong>@lang('exam.security_action_submit')</strong>
                            <small>@lang('exam.security_action_submit_hint')</small>
                        </span>
                    </label>
                    <label class="online-exam-security-action" for="security_violation_action_lock">
                        <input type="radio" name="security_violation_action" id="security_violation_action_lock" value="lock" {{ $securityAction === 'lock' ? 'checked' : '' }}>
                        <span>
                            <strong>@lang('exam.security_action_lock')</strong>
                            <small>@lang('exam.security_action_lock_hint')</small>
                        </span>
                    </label>
                </div>
                @if ($errors->has('security_violation_action'))
                    <span class="text-danger">{{ $errors->first('security_violation_action') }}</span>
                @endif
            </div>
        </div>

        <div class="online-exam-security-group">
            <h5>@lang('exam.security_group_counts')</h5>
            <div class="online-exam-security-check">
                <input type="checkbox" id="security_count_tab_hidden" class="common-checkbox" name="security_count_tab_hidden" value="1" {{ $countTab ? 'checked' : '' }}>
                <label for="security_count_tab_hidden">@lang('exam.security_count_tab_hidden')</label>
            </div>
            <div class="online-exam-security-check">
                <input type="checkbox" id="security_count_focus_lost" class="common-checkbox" name="security_count_focus_lost" value="1" {{ $countFocus ? 'checked' : '' }}>
                <label for="security_count_focus_lost">@lang('exam.security_count_focus_lost')</label>
            </div>
            <div class="online-exam-security-check">
                <input type="checkbox" id="security_count_copy_paste" class="common-checkbox" name="security_count_copy_paste" value="1" {{ $countCopy ? 'checked' : '' }}>
                <label for="security_count_copy_paste">@lang('exam.security_count_copy_paste')</label>
            </div>
            <div class="online-exam-security-field" style="margin-top: 12px;">
                <label class="primary_input_label" for="security_focus_grace_seconds">@lang('exam.security_focus_grace_seconds')</label>
                <input class="primary_input_field form-control{{ $errors->has('security_focus_grace_seconds') ? ' is-invalid' : '' }}"
                    type="number" min="0" max="30" name="security_focus_grace_seconds" id="security_focus_grace_seconds"
                    value="{{ $graceSeconds }}">
                @if ($errors->has('security_focus_grace_seconds'))
                    <span class="text-danger">{{ $errors->first('security_focus_grace_seconds') }}</span>
                @endif
            </div>
        </div>

        <div class="online-exam-security-group">
            <h5>@lang('exam.security_group_protection')</h5>
            <div class="online-exam-security-check">
                <input type="checkbox" id="security_block_clipboard" class="common-checkbox" name="security_block_clipboard" value="1" {{ $blockClipboard ? 'checked' : '' }}>
                <label for="security_block_clipboard">@lang('exam.security_block_clipboard')</label>
            </div>
            <div class="online-exam-security-check">
                <input type="checkbox" id="security_block_selection" class="common-checkbox" name="security_block_selection" value="1" {{ $blockSelection ? 'checked' : '' }}>
                <label for="security_block_selection">@lang('exam.security_block_selection')</label>
            </div>
        </div>
    </div>

    <div class="online-exam-security-group">
        <h5>@lang('exam.security_group_order')</h5>
        <div class="online-exam-security-check">
            <input type="checkbox" id="shuffle_enabled" class="common-checkbox" name="shuffle_enabled" value="1" {{ $shuffleEnabled ? 'checked' : '' }}>
            <label for="shuffle_enabled">@lang('exam.shuffle_enabled')</label>
        </div>
        <div class="online-exam-security-field" id="online-exam-shuffle-times">
            <label class="primary_input_label" for="shuffle_times">@lang('exam.shuffle_times')</label>
            <input class="primary_input_field form-control{{ $errors->has('shuffle_times') ? ' is-invalid' : '' }}"
                type="number" min="1" max="10" name="shuffle_times" id="shuffle_times"
                value="{{ $shuffleTimes }}">
            @if ($errors->has('shuffle_times'))
                <span class="text-danger">{{ $errors->first('shuffle_times') }}</span>
            @endif
        </div>
    </div>
</div>
@push('script')
<script>
    (function () {
        var toggle = document.getElementById('security_enabled');
        var rules = document.getElementById('online-exam-security-rules');
        if (!toggle || !rules) {
            return;
        }
        function syncSecurityRules() {
            rules.style.display = toggle.checked ? '' : 'none';
        }
        toggle.addEventListener('change', syncSecurityRules);
        syncSecurityRules();

        var shuffleToggle = document.getElementById('shuffle_enabled');
        var shuffleTimes = document.getElementById('online-exam-shuffle-times');
        if (shuffleToggle && shuffleTimes) {
            function syncShuffleTimes() {
                shuffleTimes.style.display = shuffleToggle.checked ? '' : 'none';
            }
            shuffleToggle.addEventListener('change', syncShuffleTimes);
            syncShuffleTimes();
        }
    })();
</script>
@endpush
