
<?php $s = $student ?? null; ?>

<?php if(is_show('region')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.region'); ?>
                <?php if(is_required('region') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('region') ? ' is-invalid' : ''); ?>"
                type="text" name="region" value="<?php echo e(old('region', optional($s)->region)); ?>">
            <?php if($errors->has('region')): ?>
                <span class="text-danger"><?php echo e($errors->first('region')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('zone')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.zone'); ?>
                <?php if(is_required('zone') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('zone') ? ' is-invalid' : ''); ?>"
                type="text" name="zone" value="<?php echo e(old('zone', optional($s)->zone)); ?>">
            <?php if($errors->has('zone')): ?>
                <span class="text-danger"><?php echo e($errors->first('zone')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('woreda')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.woreda'); ?>
                <?php if(is_required('woreda') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('woreda') ? ' is-invalid' : ''); ?>"
                type="text" name="woreda" value="<?php echo e(old('woreda', optional($s)->woreda)); ?>">
            <?php if($errors->has('woreda')): ?>
                <span class="text-danger"><?php echo e($errors->first('woreda')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('kebele')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.kebele'); ?>
                <?php if(is_required('kebele') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('kebele') ? ' is-invalid' : ''); ?>"
                type="text" name="kebele" value="<?php echo e(old('kebele', optional($s)->kebele)); ?>">
            <?php if($errors->has('kebele')): ?>
                <span class="text-danger"><?php echo e($errors->first('kebele')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if(is_show('area')): ?>
    <div class="col-lg-6 mt-4">
        <div class="primary_input">
            <label class="primary_input_label" for=""><?php echo app('translator')->get('student.area'); ?>
                <?php if(is_required('area') == true): ?><span class="text-danger"> *</span><?php endif; ?>
            </label>
            <input class="primary_input_field form-control<?php echo e($errors->has('area') ? ' is-invalid' : ''); ?>"
                type="text" name="area" value="<?php echo e(old('area', optional($s)->area)); ?>">
            <?php if($errors->has('area')): ?>
                <span class="text-danger"><?php echo e($errors->first('area')); ?></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/studentInformation/partials/ethiopia_location_fields.blade.php ENDPATH**/ ?>