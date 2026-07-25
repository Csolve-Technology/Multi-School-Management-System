<?php $__env->startSection('title'); ?>
    City Education Office
<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6">
                    <h1>City Education Office Dashboard</h1>
                </div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="<?php echo e(route('city.schools')); ?>" class="primary-btn small fix-gr-bg">Schools</a>
                    <a href="<?php echo e(route('city.export', ['date' => $date])); ?>" class="primary-btn small fix-gr-bg">Export CSV</a>
                    <a href="<?php echo e(route('city.audit')); ?>" class="primary-btn small fix-gr-bg">Break-glass audit</a>
                </div>
            </div>
        </div>
    </section>

    <?php if($breakGlass): ?>
        <div class="alert alert-warning">
            Active break-glass on <strong><?php echo e(optional($breakGlass->school)->school_name); ?></strong>
            (expires <?php echo e(optional($breakGlass->expires_at)->format('Y-m-d H:i')); ?>).
            <a href="<?php echo e(route('city.exit-school')); ?>">Exit to City Office</a>
        </div>
    <?php endif; ?>

    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['schools']); ?></h3>
                        <p>Schools</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['students_active']); ?></h3>
                        <p>Active students</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['staff_total']); ?></h3>
                        <p>Staff</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['attendance_rate'] !== null ? $totals['attendance_rate'].'%' : '—'); ?></h3>
                        <p>Attendance (<?php echo e($date); ?>)</p>
                    </div>
                </div>
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">School comparison (metrics date: <?php echo e($date); ?>)</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>School</th>
                                        <th>Students</th>
                                        <th>Staff</th>
                                        <th>Classes</th>
                                        <th>Attendance</th>
                                        <th>Fees collected</th>
                                        <th>Break-glass</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $metrics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <tr>
                                            <td><?php echo e(optional($m->school)->school_name); ?></td>
                                            <td><?php echo e($m->students_active); ?> / <?php echo e($m->students_total); ?></td>
                                            <td><?php echo e($m->staff_total); ?></td>
                                            <td><?php echo e($m->classes_total); ?></td>
                                            <td>
                                                <?php if($m->attendance_total): ?>
                                                    <?php echo e($m->attendance_present); ?>/<?php echo e($m->attendance_total); ?>

                                                    (<?php echo e($m->attendanceRate()); ?>%)
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e(number_format($m->fees_collected, 2)); ?></td>
                                            <td>
                                                <button type="button" class="primary-btn small fix-gr-bg"
                                                    data-toggle="modal"
                                                    data-target="#breakGlassModal<?php echo e($m->school_id); ?>">Enter</button>

                                                <div class="modal fade" id="breakGlassModal<?php echo e($m->school_id); ?>" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content">
                                                            <form method="POST" action="<?php echo e(route('city.enter-school', $m->school_id)); ?>">
                                                                <?php echo csrf_field(); ?>
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Break-glass: <?php echo e(optional($m->school)->school_name); ?></h5>
                                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p>This action is audited. Provide a reason (min 10 characters).</p>
                                                                    <textarea name="reason" class="form-control" rows="3" required minlength="10"></textarea>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="primary-btn tr-bg" data-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="primary-btn fix-gr-bg">Start session</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr>
                                            <td colspan="7">
                                                No metrics yet. Run:
                                                <code>php artisan city:aggregate-metrics</code>
                                                after schools are onboarded.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\school\resources\views/backEnd/city/dashboard.blade.php ENDPATH**/ ?>