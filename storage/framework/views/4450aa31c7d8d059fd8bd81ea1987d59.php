<?php $__env->startSection('title'); ?>
    City Schools
<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <?php
        $studentTotal = 0;
        $teacherTotal = 0;
        $staffTotal = 0;
        foreach ($schools as $school) {
            $row = $counts[$school->id] ?? ['students' => 0, 'teachers' => 0, 'staff' => 0];
            $studentTotal += (int) $row['students'];
            $teacherTotal += (int) $row['teachers'];
            $staffTotal += (int) $row['staff'];
        }
        $levelLabel = [
            'secondary' => 'Secondary',
            'primary' => 'Primary',
            'preprimary' => 'Pre-primary',
            'other' => 'Other',
        ];
    ?>
    <style>
        .dir-page { color: #243028; font-size: 14px; line-height: 1.45; margin-bottom: 28px; }
        .dir-page * { box-sizing: border-box; }
        .dir-top { display: flex; justify-content: space-between; gap: 18px; align-items: flex-start; margin-bottom: 16px; }
        .dir-back { color: #3d6b58; font-size: 13px; font-weight: 600; text-decoration: none; }
        .dir-back:hover { text-decoration: underline; color: #245c4a; }
        .dir-title { margin: 6px 0 0; font-size: 30px; line-height: 1.15; font-weight: 700; color: #1c3b2e; }
        .dir-meta { margin: 6px 0 0; color: #5e6d64; font-size: 13px; }
        .dir-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
        .dir-actions a, .dir-actions .primary-btn, .dir-row-actions a, .dir-row-actions .primary-btn {
            display: inline-flex !important; align-items: center; height: 32px !important; min-height: 32px !important;
            line-height: 32px !important; padding: 0 10px !important; border-radius: 8px !important;
            background: #fff !important; background-image: none !important; color: #245c4a !important;
            border: 1px solid #c9ddd2 !important; box-shadow: none !important; font-size: 13px !important; font-weight: 600 !important;
            text-decoration: none; white-space: nowrap; text-transform: none !important; letter-spacing: 0 !important;
        }
        .dir-actions .is-primary, .dir-row-actions .is-open {
            background: #245c4a !important; color: #fff !important; border-color: #245c4a !important;
        }
        .dir-actions .primary-btn.bg-danger, .dir-row-actions .primary-btn.bg-danger {
            color: #9f1239 !important; border-color: #fecdd3 !important; background: #fff !important;
        }
        .dir-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; background: #fff; border: 1px solid #e4ece7; border-radius: 12px; padding: 12px; margin-bottom: 14px; }
        .dir-filters label { display: block; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #6b7c72; margin-bottom: 4px; }
        .dir-filters select, .dir-filters input { height: 36px; border: 1px solid #d5e3db; border-radius: 8px; padding: 0 8px; min-width: 180px; background: #fff; color: #243028; }
        .dir-filters button, .dir-filters .dir-reset { height: 36px; border-radius: 8px; padding: 0 14px; font-weight: 700; font-size: 13px; }
        .dir-filters button { background: #245c4a; color: #fff; border: 0; }
        .dir-filters .dir-reset { display: inline-flex; align-items: center; color: #245c4a; text-decoration: none; border: 1px solid #c9ddd2; }
        .dir-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); background: #fff; border: 1px solid #e4ece7; border-radius: 12px; margin-bottom: 14px; overflow: hidden; }
        .dir-stat { padding: 14px 16px; border-right: 1px solid #eef3f0; }
        .dir-stat:last-child { border-right: 0; }
        .dir-stat span { display: block; font-size: 12px; color: #6b7c72; }
        .dir-stat strong { display: block; margin-top: 4px; font-size: 24px; line-height: 1.1; color: #1c3b2e; font-weight: 700; font-variant-numeric: tabular-nums; }
        .dir-card { background: #fff; border: 1px solid #e4ece7; border-radius: 12px; padding: 8px 8px 4px; min-width: 0; }
        .dir-table-wrap { overflow: auto; }
        .dir-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .dir-table th { text-align: left; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; color: #6b7c72; padding: 10px 8px; border-bottom: 1px solid #e4ece7; white-space: nowrap; }
        .dir-table td { padding: 10px 8px; border-bottom: 1px solid #f3f6f4; vertical-align: middle; }
        .dir-table .num { text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; }
        .dir-name { font-weight: 700; color: #1c3b2e; text-decoration: none; }
        .dir-name:hover { text-decoration: underline; }
        .dir-sub { display: block; margin-top: 2px; color: #6b7c72; font-size: 12px; font-weight: 500; }
        .dir-badge { display: inline-block; margin-top: 4px; padding: 1px 7px; border-radius: 99px; background: #e7f2ec; color: #245c4a; font-size: 11px; font-weight: 700; }
        .dir-badge.primary { background: #f6f0e4; color: #8d6a32; }
        .dir-badge.preprimary { background: #eef6e8; color: #3f6b2a; }
        .dir-row-actions { display: flex; flex-wrap: nowrap; gap: 6px; justify-content: flex-start; min-width: 210px; }
        .dir-empty { color: #6b7c72; margin: 12px 8px; }
        @media (max-width: 900px) {
            .dir-strip { grid-template-columns: 1fr 1fr; }
            .dir-stat { border-bottom: 1px solid #eef3f0; }
            .dir-top { display: block; }
            .dir-title { font-size: 24px; }
            .dir-actions { justify-content: flex-start; margin-top: 10px; }
        }
    </style>

    <div class="dir-page">
        <header class="dir-top">
            <div>
                <a class="dir-back" href="<?php echo e(route('city.dashboard')); ?>">City dashboard</a>
                <h1 class="dir-title">Schools</h1>
                <p class="dir-meta">Active schools under the City Education Office. Figures are the current academic year.</p>
            </div>
            <div class="dir-actions">
                <?php if(!empty($canOnboard) && userPermission('city.schools.onboard')): ?>
                    <a class="is-primary" href="<?php echo e(route('city.schools.onboard')); ?>">Add school</a>
                <?php endif; ?>
            </div>
        </header>

        <form class="dir-filters" method="GET" action="<?php echo e(route('city.schools')); ?>">
            <div>
                <label for="dir-q">Search</label>
                <input id="dir-q" type="search" name="q" value="<?php echo e($q); ?>" placeholder="Name, domain, or email">
            </div>
            <div>
                <label for="dir-level">Level</label>
                <select id="dir-level" name="level">
                    <option value="">All levels</option>
                    <?php $__currentLoopData = $levelLabel; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($key); ?>" <?php echo e($level === $key ? 'selected' : ''); ?>><?php echo e($label); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <button type="submit">Apply</button>
            <a class="dir-reset" href="<?php echo e(route('city.schools')); ?>">Reset</a>
        </form>

        <section class="dir-strip" aria-label="Directory totals">
            <div class="dir-stat"><span>Schools</span><strong><?php echo e(number_format($schools->count())); ?></strong></div>
            <div class="dir-stat"><span>Active students</span><strong><?php echo e(number_format($studentTotal)); ?></strong></div>
            <div class="dir-stat"><span>Teachers</span><strong><?php echo e(number_format($teacherTotal)); ?></strong></div>
            <div class="dir-stat"><span>Other staff</span><strong><?php echo e(number_format($staffTotal)); ?></strong></div>
        </section>

        <section class="dir-card">
            <div class="dir-table-wrap">
                <table class="dir-table">
                    <thead>
                        <tr>
                            <th>School</th>
                            <th>Organization</th>
                            <th class="num">Students</th>
                            <th class="num">Teachers</th>
                            <th class="num">Staff</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $schools; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $school): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $row = $counts[$school->id] ?? ['students' => 0, 'teachers' => 0, 'staff' => 0];
                                $n = strtolower((string) $school->school_name);
                                if (str_contains($n, 'preprimary') || str_contains($n, 'pre-primary') || str_contains($n, 'pre primary')) {
                                    $badge = 'Pre-primary';
                                    $badgeClass = 'preprimary';
                                } elseif (str_contains($n, 'secondary')) {
                                    $badge = 'Secondary';
                                    $badgeClass = '';
                                } elseif (str_contains($n, 'primary')) {
                                    $badge = 'Primary';
                                    $badgeClass = 'primary';
                                } else {
                                    $badge = 'School';
                                    $badgeClass = '';
                                }
                            ?>
                            <tr>
                                <td>
                                    <a class="dir-name" href="<?php echo e(route('city.schools.show', $school->id)); ?>"><?php echo e($school->school_name); ?></a>
                                    <span class="dir-sub"><?php echo e($school->domain); ?><?php if($school->email): ?> · <?php echo e($school->email); ?><?php endif; ?></span>
                                    <span class="dir-badge <?php echo e($badgeClass); ?>"><?php echo e($badge); ?></span>
                                </td>
                                <td><?php echo e(optional($school->organization)->name ?: '—'); ?></td>
                                <td class="num"><?php echo e(number_format($row['students'])); ?></td>
                                <td class="num"><?php echo e(number_format($row['teachers'])); ?></td>
                                <td class="num"><?php echo e(number_format($row['staff'])); ?></td>
                                <td><?php echo e((int) $school->active_status === 1 ? 'Active' : 'Inactive'); ?></td>
                                <td>
                                    <div class="dir-row-actions">
                                        <a class="is-open" href="<?php echo e(route('city.schools.show', $school->id)); ?>">Open</a>
                                        <?php echo $__env->make('backEnd.city.partials.break_glass_enter_modal', [
                                            'breakGlassSchoolId' => $school->id,
                                            'breakGlassSchoolName' => $school->school_name,
                                        ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                        <?php if(!empty($canManage) && userPermission('city.schools.configure') && (int)$school->id !== cityPlatformSchoolId()): ?>
                                            <a href="<?php echo e(route('city.schools.configure', $school->id)); ?>">Edit</a>
                                        <?php endif; ?>
                                        <?php echo $__env->make('backEnd.city.partials.school_delete_modal', [
                                            'school' => $school,
                                            'canManage' => $canManage ?? false,
                                            'studentCount' => $row['students'],
                                            'deleteModalId' => 'cityDeleteSchool'.$school->id,
                                            'deleteButtonId' => 'delete-school-'.$school->id,
                                            'deleteLabel' => 'Delete',
                                        ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="7"><p class="dir-empty">No schools match this search.</p></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/city/schools.blade.php ENDPATH**/ ?>