<?php $__env->startSection('title'); ?>
    Onboard school
<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>Onboard school</h1></div>
                <div class="col-lg-6 text-right mt-10">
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
                <p class="mb-20">Creates an independent school tenant (settings, admin login, permissions). Academic data is not copied. Same steps as <code>php artisan city:onboard-school</code>.</p>
                <form method="POST" action="<?php echo e(route('city.schools.onboard.store')); ?>">
                    <?php echo csrf_field(); ?>
                    <div class="row">
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">School name <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="name" value="<?php echo e(old('name')); ?>" required maxlength="200">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Domain key <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="text" name="domain" value="<?php echo e(old('domain')); ?>" required maxlength="191" placeholder="addisketema">
                                <small>Letters and numbers only. Used as the subdomain when DNS is ready.</small>
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">School admin email <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="email" name="email" value="<?php echo e(old('email')); ?>" required maxlength="191">
                            </div>
                        </div>
                        <div class="col-lg-3 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Admin password <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="password" name="password" required minlength="8">
                            </div>
                        </div>
                        <div class="col-lg-3 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Confirm password <span class="text-danger">*</span></label>
                                <input class="primary-input form-control" type="password" name="password_confirmation" required minlength="8">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Phone</label>
                                <input class="primary-input form-control" type="text" name="phone" value="<?php echo e(old('phone')); ?>" maxlength="40">
                            </div>
                        </div>
                        <div class="col-lg-6 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Address</label>
                                <input class="primary-input form-control" type="text" name="address" value="<?php echo e(old('address')); ?>" maxlength="500">
                            </div>
                        </div>
                        <div class="col-lg-4 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Academic year</label>
                                <input class="primary-input form-control" type="text" name="year" value="<?php echo e(old('year', date('Y'))); ?>" maxlength="16">
                            </div>
                        </div>
                        <div class="col-lg-4 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Organization <span class="text-danger">*</span></label>
                                <select class="primary-input form-control" name="org_id" required>
                                    <?php $__currentLoopData = $organizations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $org): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($org->id); ?>" <?php echo e((int)old('org_id', optional($defaultOrg)->id) === (int)$org->id ? 'selected' : ''); ?>><?php echo e($org->name); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-4 mb-20">
                            <div class="primary_input">
                                <label class="primary_input_label">Copy settings from</label>
                                <select class="primary-input form-control" name="template">
                                    <option value="">Default template</option>
                                    <?php $__currentLoopData = $templates; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tpl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($tpl->id); ?>" <?php echo e((int)old('template', $defaultTemplate) === (int)$tpl->id ? 'selected' : ''); ?>><?php echo e($tpl->school_name); ?> (<?php echo e($tpl->domain); ?>)</option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="primary-btn fix-gr-bg">Create school</button>
                </form>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/city/school-onboard.blade.php ENDPATH**/ ?>