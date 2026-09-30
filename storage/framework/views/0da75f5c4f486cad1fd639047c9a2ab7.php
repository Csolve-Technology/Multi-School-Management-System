<?php $__env->startSection('title'); ?>
    Break-glass audit
<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6"><h1>Break-glass audit log</h1></div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="<?php echo e(route('city.dashboard')); ?>" class="primary-btn small fix-gr-bg">Dashboard</a>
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
                                <th>Started</th>
                                <th>Ended</th>
                                <th>Officer</th>
                                <th>School</th>
                                <th>Mode</th>
                                <th>Reason</th>
                                <th>Writes</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e(optional($log->started_at)->format('Y-m-d H:i')); ?></td>
                                    <td><?php echo e(optional($log->ended_at)->format('Y-m-d H:i') ?: '—'); ?></td>
                                    <td><?php echo e(optional($log->cityUser)->full_name); ?></td>
                                    <td><?php echo e(optional($log->school)->school_name); ?></td>
                                    <td><?php echo e($log->allowsWrite() ? 'Write' : 'Read-only'); ?></td>
                                    <td><?php echo e($log->reason); ?></td>
                                    <td><?php echo e($log->actions_count ?? 0); ?></td>
                                    <td><?php echo e($log->ip); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="8">No break-glass events yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-20"><?php echo e($logs->links()); ?></div>
            </div>

            <div class="white-box mt-20">
                <h4 class="mb-20">Onboard / configure log</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>When</th>
                                <th>Officer</th>
                                <th>Action</th>
                                <th>School</th>
                                <th>Summary</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $adminLogs ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e(optional($row->created_at)->format('Y-m-d H:i')); ?></td>
                                    <td><?php echo e(optional($row->actor)->full_name); ?></td>
                                    <td><?php echo e($row->action); ?></td>
                                    <td><?php echo e(optional($row->school)->school_name ?: '—'); ?></td>
                                    <td><?php echo e($row->payload_summary); ?></td>
                                    <td><?php echo e($row->ip); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="6">No onboard or configure events yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/city/audit.blade.php ENDPATH**/ ?>