<?php
    $deleteModalId = $deleteModalId ?? 'cityDeleteSchoolModal';
    $deleteButtonId = $deleteButtonId ?? 'delete-school';
    $deleteLabel = $deleteLabel ?? 'Delete school';
?>
<?php if(!empty($canManage) && userPermission('city.schools.destroy') && (int)$school->id !== cityPlatformSchoolId() && (int)$school->id !== cityTemplateSchoolId()): ?>
    <button type="button" class="primary-btn small bg-danger text-white" id="<?php echo e($deleteButtonId); ?>" data-toggle="modal" data-target="#<?php echo e($deleteModalId); ?>">
        <?php echo e($deleteLabel); ?>

    </button>
    <div class="modal fade admin-query" id="<?php echo e($deleteModalId); ?>" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Delete <?php echo e($school->school_name); ?></h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="<?php echo e(route('city.schools.destroy.post', $school->id)); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="modal-body">
                        <p>This deactivates the school, disables its admin logins, and frees the domain key. Student and fee records stay in the database for audit.</p>
                        <?php if(!empty($studentCount) && $studentCount > 0): ?>
                            <div class="alert alert-warning">
                                This school has <strong><?php echo e($studentCount); ?></strong> student record(s).
                            </div>
                            <div class="primary_input mb-20">
                                <label class="primary_input_label">
                                    <input type="checkbox" name="confirm_force" value="1"> Remove anyway (deactivate tenant)
                                </label>
                            </div>
                        <?php endif; ?>
                        <div class="primary_input">
                            <label class="primary_input_label">Type the school name to confirm <span class="text-danger">*</span></label>
                            <input class="primary-input form-control" type="text" name="confirm_name" required maxlength="200" placeholder="<?php echo e($school->school_name); ?>">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="primary-btn tr-bg" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="primary-btn bg-danger text-white">Delete school</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/city/partials/school_delete_modal.blade.php ENDPATH**/ ?>