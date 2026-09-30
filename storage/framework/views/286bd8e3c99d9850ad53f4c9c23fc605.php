
<?php
    $p = $parents ?? null;
    $educationLevels = config('student_ethiopia.education_levels', []);
    $familyHeadGender = config('student_ethiopia.family_head_gender', []);
?>

<?php if(is_show('fathers_education_level')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.fathers_education_level'); ?>
                <?php if(is_required('fathers_education_level') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <select class="primary_select form-control<?php echo e($errors->has('fathers_education_level') ? ' is-invalid' : ''); ?>"
                name="fathers_education_level" id="fathers_education_level">
                <option data-display="<?php echo app('translator')->get('student.fathers_education_level'); ?>" value=""><?php echo app('translator')->get('student.fathers_education_level'); ?></option>
                <?php $__currentLoopData = $educationLevels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"
                        <?php echo e(old('fathers_education_level', optional($p)->fathers_education_level) == $value ? 'selected' : ''); ?>>
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($errors->has('fathers_education_level')): ?>
                <span class="text-danger"><?php echo e($errors->first('fathers_education_level')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('mothers_education_level')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.mothers_education_level'); ?>
                <?php if(is_required('mothers_education_level') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <select class="primary_select form-control<?php echo e($errors->has('mothers_education_level') ? ' is-invalid' : ''); ?>"
                name="mothers_education_level" id="mothers_education_level">
                <option data-display="<?php echo app('translator')->get('student.mothers_education_level'); ?>" value=""><?php echo app('translator')->get('student.mothers_education_level'); ?></option>
                <?php $__currentLoopData = $educationLevels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"
                        <?php echo e(old('mothers_education_level', optional($p)->mothers_education_level) == $value ? 'selected' : ''); ?>>
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($errors->has('mothers_education_level')): ?>
                <span class="text-danger"><?php echo e($errors->first('mothers_education_level')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('family_head_gender')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.family_head_gender'); ?>
                <?php if(is_required('family_head_gender') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <select class="primary_select form-control<?php echo e($errors->has('family_head_gender') ? ' is-invalid' : ''); ?>"
                name="family_head_gender" id="family_head_gender">
                <option data-display="<?php echo app('translator')->get('student.family_head_gender'); ?>" value=""><?php echo app('translator')->get('student.family_head_gender'); ?></option>
                <?php $__currentLoopData = $familyHeadGender; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"
                        <?php echo e(old('family_head_gender', optional($p)->family_head_gender) == $value ? 'selected' : ''); ?>>
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($errors->has('family_head_gender')): ?>
                <span class="text-danger"><?php echo e($errors->first('family_head_gender')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/studentInformation/partials/ethiopia_parent_fields.blade.php ENDPATH**/ ?>