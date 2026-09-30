<?php
    $breakGlassSchoolId = $breakGlassSchoolId ?? null;
    $breakGlassSchoolName = $breakGlassSchoolName ?? 'this school';
?>
<?php if($breakGlassSchoolId): ?>
<button type="button" class="primary-btn small fix-gr-bg"
    data-toggle="modal"
    data-target="#breakGlassModal<?php echo e($breakGlassSchoolId); ?>">Enter</button>

<div class="modal fade" id="breakGlassModal<?php echo e($breakGlassSchoolId); ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="<?php echo e(route('city.enter-school', $breakGlassSchoolId)); ?>">
                <?php echo csrf_field(); ?>
                <div class="modal-header">
                    <h5 class="modal-title">Break-glass: <?php echo e($breakGlassSchoolName); ?></h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p>This action is audited. You stay signed in as yourself with that school’s Admin menu. Provide a reason (min 10 characters).</p>
                    <textarea name="reason" class="form-control" rows="3" required minlength="10" placeholder="Why you need to open this school"></textarea>
                    <div class="mt-15">
                        <label class="d-flex align-items-start" style="gap:8px;">
                            <input type="checkbox" name="allow_write" value="1" class="mt-1">
                            <span>
                                <strong>Allow changes</strong> (write). Default is read-only monitoring.
                                <br><small>Write still requires this reason. Every POST/PUT/DELETE is logged.</small>
                            </span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="primary-btn tr-bg" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="primary-btn fix-gr-bg">Start session</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/city/partials/break_glass_enter_modal.blade.php ENDPATH**/ ?>