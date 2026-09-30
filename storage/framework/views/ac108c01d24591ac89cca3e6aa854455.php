<?php $__env->startSection('title'); ?>
    City Schools
<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>City schools</h1></div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="<?php echo e(route('city.dashboard')); ?>" class="primary-btn small fix-gr-bg">Dashboard</a>
                    <?php if(!empty($canOnboard) && userPermission('city.schools.onboard')): ?>
                        <a href="<?php echo e(route('city.schools.onboard')); ?>" class="primary-btn small fix-gr-bg">Add school</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Domain</th>
                                <th>Organization</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $schools; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $school): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e($school->school_name); ?></td>
                                    <td><?php echo e($school->domain); ?></td>
                                    <td><?php echo e(optional($school->organization)->name); ?></td>
                                    <td><?php echo e($school->email); ?></td>
                                    <td><?php echo e($school->active_status == 1 ? 'Active' : 'Inactive'); ?></td>
                                    <td>
                                        <a href="<?php echo e(route('city.schools.show', $school->id)); ?>" class="primary-btn small fix-gr-bg">Details</a>
                                        <?php if(!empty($canManage) && userPermission('city.schools.configure') && (int)$school->id !== cityPlatformSchoolId()): ?>
                                            <a href="<?php echo e(route('city.schools.configure', $school->id)); ?>" class="primary-btn small tr-bg">Edit</a>
                                        <?php endif; ?>
                                        <?php if(!empty($canManage) && userPermission('city.schools.destroy') && (int)$school->id !== cityPlatformSchoolId() && (int)$school->id !== cityTemplateSchoolId()): ?>
                                            <a href="<?php echo e(route('city.schools.show', $school->id)); ?>#delete-school" class="primary-btn small bg-danger text-white">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="6">No schools assigned to your organization yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/mmcityue/public_html/resources/views/backEnd/city/schools.blade.php ENDPATH**/ ?>