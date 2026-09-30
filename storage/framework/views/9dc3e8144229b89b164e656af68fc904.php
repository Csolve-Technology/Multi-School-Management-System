
<?php
    $s = $student ?? null;
    $admissionTypes = config('student_ethiopia.admission_types', []);
    $disabilityOpts = config('student_ethiopia.disability_options', []);
    $economicOpts = config('student_ethiopia.economic_status', []);
    $parentStatusOpts = config('student_ethiopia.parent_status', []);
?>

<?php if(is_show('admission_type')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.admission_type'); ?>
                <?php if(is_required('admission_type') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <select class="primary_select form-control<?php echo e($errors->has('admission_type') ? ' is-invalid' : ''); ?>"
                name="admission_type" id="admission_type">
                <option data-display="<?php echo app('translator')->get('student.admission_type'); ?>" value=""><?php echo app('translator')->get('student.admission_type'); ?></option>
                <?php $__currentLoopData = $admissionTypes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"
                        <?php echo e(old('admission_type', optional($s)->admission_type) == $value ? 'selected' : ''); ?>>
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($errors->has('admission_type')): ?>
                <span class="text-danger"><?php echo e($errors->first('admission_type')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('disability')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.disability'); ?>
                <?php if(is_required('disability') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <select class="primary_select form-control<?php echo e($errors->has('disability') ? ' is-invalid' : ''); ?>"
                name="disability" id="student_disability">
                <option data-display="<?php echo app('translator')->get('student.disability'); ?>" value=""><?php echo app('translator')->get('student.disability'); ?></option>
                <?php $__currentLoopData = $disabilityOpts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"
                        <?php echo e(old('disability', optional($s)->disability) == $value ? 'selected' : ''); ?>>
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($errors->has('disability')): ?>
                <span class="text-danger"><?php echo e($errors->first('disability')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('disability_description') || is_show('disability')): ?>
    <?php
        $disabilityVal = old('disability', optional($s)->disability);
        $showDesc = $disabilityVal === 'yes';
    ?>
    <div class="col-lg-6 mt-4 <?php echo e($showDesc ? '' : 'd-none'); ?>" id="disability_description_wrap">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.disability_description'); ?>
                <?php if(is_required('disability_description') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('disability_description') ? ' is-invalid' : ''); ?>"
                type="text" name="disability_description" id="disability_description"
                value="<?php echo e(old('disability_description', optional($s)->disability_description)); ?>">
            <?php if($errors->has('disability_description')): ?>
                <span class="text-danger"><?php echo e($errors->first('disability_description')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('country_of_birth')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.country_of_birth'); ?>
                <?php if(is_required('country_of_birth') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('country_of_birth') ? ' is-invalid' : ''); ?>"
                type="text" name="country_of_birth"
                value="<?php echo e(old('country_of_birth', optional($s)->country_of_birth)); ?>">
            <?php if($errors->has('country_of_birth')): ?>
                <span class="text-danger"><?php echo e($errors->first('country_of_birth')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('region_of_birth')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.region_of_birth'); ?>
                <?php if(is_required('region_of_birth') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('region_of_birth') ? ' is-invalid' : ''); ?>"
                type="text" name="region_of_birth"
                value="<?php echo e(old('region_of_birth', optional($s)->region_of_birth)); ?>">
            <?php if($errors->has('region_of_birth')): ?>
                <span class="text-danger"><?php echo e($errors->first('region_of_birth')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('zone_of_birth')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.zone_of_birth'); ?>
                <?php if(is_required('zone_of_birth') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('zone_of_birth') ? ' is-invalid' : ''); ?>"
                type="text" name="zone_of_birth"
                value="<?php echo e(old('zone_of_birth', optional($s)->zone_of_birth)); ?>">
            <?php if($errors->has('zone_of_birth')): ?>
                <span class="text-danger"><?php echo e($errors->first('zone_of_birth')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('woreda_of_birth')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.woreda_of_birth'); ?>
                <?php if(is_required('woreda_of_birth') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('woreda_of_birth') ? ' is-invalid' : ''); ?>"
                type="text" name="woreda_of_birth"
                value="<?php echo e(old('woreda_of_birth', optional($s)->woreda_of_birth)); ?>">
            <?php if($errors->has('woreda_of_birth')): ?>
                <span class="text-danger"><?php echo e($errors->first('woreda_of_birth')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('nationality')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.nationality'); ?>
                <?php if(is_required('nationality') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('nationality') ? ' is-invalid' : ''); ?>"
                type="text" name="nationality"
                value="<?php echo e(old('nationality', optional($s)->nationality)); ?>">
            <?php if($errors->has('nationality')): ?>
                <span class="text-danger"><?php echo e($errors->first('nationality')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('student_economic_status')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.student_economic_status'); ?>
                <?php if(is_required('student_economic_status') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <select class="primary_select form-control<?php echo e($errors->has('student_economic_status') ? ' is-invalid' : ''); ?>"
                name="student_economic_status">
                <option data-display="<?php echo app('translator')->get('student.student_economic_status'); ?>" value=""><?php echo app('translator')->get('student.student_economic_status'); ?></option>
                <?php $__currentLoopData = $economicOpts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"
                        <?php echo e((string) old('student_economic_status', optional($s)->student_economic_status) === (string) $value ? 'selected' : ''); ?>>
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($errors->has('student_economic_status')): ?>
                <span class="text-danger"><?php echo e($errors->first('student_economic_status')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('parent_status')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.parent_status'); ?>
                <?php if(is_required('parent_status') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <select class="primary_select form-control<?php echo e($errors->has('parent_status') ? ' is-invalid' : ''); ?>"
                name="parent_status">
                <option data-display="<?php echo app('translator')->get('student.parent_status'); ?>" value=""><?php echo app('translator')->get('student.parent_status'); ?></option>
                <?php $__currentLoopData = $parentStatusOpts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>"
                        <?php echo e(old('parent_status', optional($s)->parent_status) == $value ? 'selected' : ''); ?>>
                        <?php echo e($label); ?>

                    </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php if($errors->has('parent_status')): ?>
                <span class="text-danger"><?php echo e($errors->first('parent_status')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/studentInformation/partials/ethiopia_personal_fields.blade.php ENDPATH**/ ?>