<?php
    $breakGlassBanner = function_exists('activeBreakGlass') ? activeBreakGlass() : null;
    $breakGlassWrite = $breakGlassBanner && $breakGlassBanner->allowsWrite();
?>
<?php if($breakGlassBanner): ?>
    <div class="alert <?php echo e($breakGlassWrite ? 'alert-danger' : 'alert-warning'); ?> mb-0" style="border-radius:0;">
        <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap">
            <span>
                Break-glass on <strong><?php echo e(optional($breakGlassBanner->school)->school_name); ?></strong>
                as school administrator —
                <strong><?php echo e($breakGlassWrite ? 'WRITE' : 'read-only'); ?></strong>.
                Expires <strong><?php echo e(optional($breakGlassBanner->expires_at)->format('Y-m-d H:i')); ?></strong>
                <span id="cityBreakGlassCountdown"></span>
            </span>
            <a href="<?php echo e(route('city.exit-school')); ?>" class="primary-btn small fix-gr-bg ml-2">Exit to City Office</a>
        </div>
    </div>
    <script>
        (function () {
            var el = document.getElementById('cityBreakGlassCountdown');
            var ends = <?php echo e(optional($breakGlassBanner->expires_at)->timestamp ? $breakGlassBanner->expires_at->timestamp * 1000 : 0); ?>;
            if (!el || !ends) return;
            function tick() {
                var left = Math.max(0, Math.floor((ends - Date.now()) / 1000));
                var m = Math.floor(left / 60);
                var s = left % 60;
                el.textContent = ' (' + m + 'm ' + (s < 10 ? '0' : '') + s + 's left)';
                if (left <= 0) {
                    window.location.href = <?php echo json_encode(route('city.exit-school'), 15, 512) ?>;
                }
            }
            tick();
            setInterval(tick, 1000);
        })();
    </script>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/partials/city_break_glass_banner.blade.php ENDPATH**/ ?>