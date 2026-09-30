<?php $__env->startSection('title'); ?>
    Edit <?php echo e($school->school_name); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>Edit school</h1></div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="<?php echo e(route('city.schools.show', $school->id)); ?>" class="primary-btn small fix-gr-bg">Details</a>
                    <a href="<?php echo e(route('city.schools')); ?>" class="primary-btn small fix-gr-bg">Schools</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box">
                <?php if($errors->any()): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <p class="mb-20">Updates this school’s identity only. Students, fees and exams are not edited here — use break-glass for operational screens.</p>
                <form method="POST" action="<?php echo e(route('city.schools.configure.update', $school->id)); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="row">
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">School name <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="school_name" value="<?php echo e(old('school_name', $school->school_name)); ?>" required maxlength="200">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Domain key <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="domain" value="<?php echo e(old('domain', $school->domain)); ?>" required maxlength="191">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Phone</label>
                                <input class="primary-input form-control" type="text" name="phone" value="<?php echo e(old('phone', $school->phone)); ?>" maxlength="40">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Address</label>
                                <input class="primary-input form-control" type="text" name="address" value="<?php echo e(old('address', $school->address)); ?>" maxlength="500">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Status</label>
                                <select class="primary-input form-control" name="active_status" required>
                                    <option value="1" <?php echo e((string)old('active_status', $school->active_status) === '1' ? 'selected' : ''); ?>>Active</option>
                                    <option value="0" <?php echo e((string)old('active_status', $school->active_status) === '0' ? 'selected' : ''); ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="primary-btn fix-gr-bg">Save</button>
                </form>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/city/school-configure.blade.php ENDPATH**/ ?>