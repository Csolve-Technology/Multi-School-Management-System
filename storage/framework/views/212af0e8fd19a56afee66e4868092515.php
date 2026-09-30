<?php $__env->startSection('title'); ?>
    <?php echo e($school->school_name); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <?php
        $levelName = strtolower((string) $school->school_name);
        if (str_contains($levelName, 'preprimary') || str_contains($levelName, 'pre-primary') || str_contains($levelName, 'pre primary')) {
            $levelLabel = 'Pre-primary';
        } elseif (str_contains($levelName, 'secondary')) {
            $levelLabel = 'Secondary';
        } elseif (str_contains($levelName, 'primary')) {
            $levelLabel = 'Primary';
        } else {
            $levelLabel = 'School';
        }
        $classes = $profile['classes'];
        $maxClass = max(1, (int) $classes->max('students'));
        $status = $profile['status'];
        $staffDay = $profile['staffAttendance']['day'];
        $staffWeek = $profile['staffAttendance']['week'];
        $teacherDay = $profile['staffAttendance']['teachers'];
        $staffTrend = $profile['staffAttendance']['trend'];
        $academicLabel = $academicYear !== '' ? $academicYear : 'Current year';
        if ($profile['academic']) {
            $yearText = trim((string) ($profile['academic']->year ?? ''));
            $titleText = trim((string) ($profile['academic']->title ?? ''));
            if ($titleText !== '' && ($yearText === '' || str_contains($titleText, $yearText))) {
                $academicLabel = $titleText;
            } elseif ($yearText !== '' && $titleText !== '') {
                $academicLabel = $yearText.' '.$titleText;
            } else {
                $academicLabel = $yearText !== '' ? $yearText : $titleText;
            }
        }
        $genderTotal = $daily ? ((int) $daily->students_male + (int) $daily->students_female) : 0;
        $maleShare = $genderTotal ? round(($daily->students_male / $genderTotal) * 100, 1) : 0;
        $activeDays = $trend->filter(function ($row) {
            return (int) $row->attendance_total > 0 || (float) $row->fees_collected > 0;
        });
        $staffDays = $staffTrend->filter(function ($row) {
            return (int) $row->marked > 0;
        });
        $backQuery = array_diff_key($filterQuery, array_flip(['school_id']));
    ?>
    <style>
        .sch-page { color: #243028; font-size: 14px; line-height: 1.45; margin-bottom: 28px; }
        .sch-page * { box-sizing: border-box; }
        .sch-top { display: flex; justify-content: space-between; gap: 18px; align-items: flex-start; margin-bottom: 16px; }
        .sch-back { color: #3d6b58; font-size: 13px; font-weight: 600; text-decoration: none; }
        .sch-back:hover { text-decoration: underline; color: #245c4a; }
        .sch-title { margin: 6px 0 0; font-size: 30px; line-height: 1.15; font-weight: 700; color: #1c3b2e; }
        .sch-meta { margin: 6px 0 0; color: #5e6d64; font-size: 13px; }
        .sch-badge { display: inline-block; margin-left: 8px; padding: 2px 8px; border-radius: 99px; background: #e7f2ec; color: #245c4a; font-size: 12px; font-weight: 700; vertical-align: middle; }
        .sch-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
        .sch-actions a, .sch-actions .primary-btn {
            display: inline-flex !important; align-items: center; height: 34px !important; min-height: 34px !important;
            line-height: 34px !important; padding: 0 12px !important; border-radius: 8px !important;
            background: #fff !important; background-image: none !important; color: #245c4a !important;
            border: 1px solid #c9ddd2 !important; box-shadow: none !important; font-size: 13px !important; font-weight: 600 !important;
            text-decoration: none;
        }
        .sch-actions .primary-btn.bg-danger { color: #9f1239 !important; border-color: #fecdd3 !important; }
        .sch-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; background: #fff; border: 1px solid #e4ece7; border-radius: 12px; padding: 12px; margin-bottom: 14px; }
        .sch-filters label { display: block; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #6b7c72; margin-bottom: 4px; }
        .sch-filters select, .sch-filters input { height: 36px; border: 1px solid #d5e3db; border-radius: 8px; padding: 0 8px; min-width: 150px; background: #fff; color: #243028; }
        .sch-filters button, .sch-filters .sch-reset { height: 36px; border-radius: 8px; padding: 0 14px; font-weight: 700; font-size: 13px; }
        .sch-filters button { background: #245c4a; color: #fff; border: 0; }
        .sch-filters .sch-reset { display: inline-flex; align-items: center; color: #245c4a; text-decoration: none; border: 1px solid #c9ddd2; }
        .sch-strip { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); background: #fff; border: 1px solid #e4ece7; border-radius: 12px; margin-bottom: 14px; overflow: hidden; }
        .sch-stat { padding: 14px 16px; border-right: 1px solid #eef3f0; }
        .sch-stat:last-child { border-right: 0; }
        .sch-stat span { display: block; font-size: 12px; color: #6b7c72; }
        .sch-stat strong { display: block; margin-top: 4px; font-size: 24px; line-height: 1.1; color: #1c3b2e; font-weight: 700; }
        .sch-stat em { display: block; margin-top: 4px; font-style: normal; font-size: 12px; color: #6b7c72; }
        .sch-grid { display: grid; grid-template-columns: 1.35fr .65fr; gap: 14px; margin-bottom: 14px; }
        .sch-card { background: #fff; border: 1px solid #e4ece7; border-radius: 12px; padding: 16px; min-width: 0; }
        .sch-card h2 { margin: 0; font-size: 16px; color: #1c3b2e; }
        .sch-card p.lead { margin: 4px 0 14px; color: #6b7c72; font-size: 12.5px; }
        .sch-class { display: grid; grid-template-columns: 140px 1fr 70px; gap: 8px; align-items: center; margin-bottom: 10px; }
        .sch-class b { font-weight: 600; font-size: 13px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sch-class small { display: block; color: #6b7c72; font-weight: 500; }
        .sch-mix { height: 12px; border-radius: 99px; overflow: hidden; background: #eef3f0; }
        .sch-mix-fill { display: flex; height: 100%; }
        .sch-mix i { display: block; height: 100%; }
        .sch-mix .m { background: #245c4a; }
        .sch-mix .f { background: #c4a574; }
        .sch-mix .o { background: #d5e3db; }
        .sch-class .n { text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; }
        .sch-legend { display: flex; gap: 14px; font-size: 12px; color: #6b7c72; margin-bottom: 12px; }
        .sch-dot { display: inline-block; width: 8px; height: 8px; border-radius: 99px; margin-right: 4px; }
        .sch-split { display: flex; height: 16px; border-radius: 99px; overflow: hidden; background: #eef3f0; margin: 8px 0 10px; }
        .sch-split i { display: block; height: 100%; }
        .sch-kv { display: flex; justify-content: space-between; gap: 8px; padding: 8px 0; border-bottom: 1px solid #f0f4f1; font-size: 13px; }
        .sch-kv:last-child { border-bottom: 0; }
        .sch-kv span { color: #6b7c72; }
        .sch-trend { display: flex; align-items: flex-end; gap: 3px; height: 92px; }
        .sch-trend div { flex: 1; height: 100%; display: flex; align-items: flex-end; }
        .sch-trend i { display: block; width: 100%; background: #d7e4dc; border-radius: 3px 3px 0 0; min-height: 3px; }
        .sch-trend i.on { background: #245c4a; }
        .sch-trend.staff i.on { background: #8d6a32; }
        .sch-scale { display: flex; justify-content: space-between; color: #6b7c72; font-size: 12px; margin-top: 6px; }
        .sch-table-wrap { overflow: auto; }
        .sch-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .sch-table th { text-align: left; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; color: #6b7c72; padding: 8px; border-bottom: 1px solid #e4ece7; }
        .sch-table td { padding: 9px 8px; border-bottom: 1px solid #f3f6f4; vertical-align: top; }
        .sch-table .num { text-align: right; font-variant-numeric: tabular-nums; }
        .sch-empty { color: #6b7c72; margin: 0; }
        .sch-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
        @media (max-width: 1100px) {
            .sch-strip, .sch-grid, .sch-pair { grid-template-columns: 1fr 1fr; }
            .sch-stat { border-bottom: 1px solid #eef3f0; }
        }
        @media (max-width: 720px) {
            .sch-top, .sch-strip, .sch-grid, .sch-pair, .sch-class { display: block; }
            .sch-title { font-size: 24px; }
            .sch-actions { justify-content: flex-start; margin-top: 10px; }
            .sch-class { margin-bottom: 14px; }
        }
    </style>

    <div class="sch-page">
        <?php if(session('onboarded_credentials')): ?>
            <div class="alert alert-success">
                <strong>School admin login (shown once):</strong>
                <?php echo e(session('onboarded_credentials')['email']); ?>

                / <?php echo e(session('onboarded_credentials')['password']); ?>

                <?php if(!empty(session('onboarded_credentials')['domain'])): ?>
                    · domain <?php echo e(session('onboarded_credentials')['domain']); ?>

                <?php endif; ?>
            </div>
        <?php endif; ?>

        <header class="sch-top">
            <div>
                <a class="sch-back" href="<?php echo e(route('city.dashboard', $backQuery)); ?>">City dashboard</a>
                <h1 class="sch-title">
                    <?php echo e($school->school_name); ?>

                    <span class="sch-badge"><?php echo e($levelLabel); ?></span>
                </h1>
                <p class="sch-meta">
                    <?php echo e($academicLabel); ?>

                    <?php if($school->organization): ?> · <?php echo e($school->organization->name); ?> <?php endif; ?>
                    <?php if($school->phone): ?> · <?php echo e($school->phone); ?> <?php endif; ?>
                    <?php if($school->email): ?> · <?php echo e($school->email); ?> <?php endif; ?>
                    <?php if($school->address): ?> · <?php echo e($school->address); ?> <?php endif; ?>
                </p>
            </div>
            <div class="sch-actions">
                <a href="<?php echo e(route('city.schools')); ?>">All schools</a>
                <?php if(!empty($canManage) && userPermission('city.schools.configure') && (int)$school->id !== cityPlatformSchoolId()): ?>
                    <a href="<?php echo e(route('city.schools.configure', $school->id)); ?>">Edit</a>
                <?php endif; ?>
                <?php echo $__env->make('backEnd.city.partials.school_delete_modal', ['school' => $school, 'canManage' => $canManage ?? false, 'studentCount' => $studentCount ?? 0], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                <?php echo $__env->make('backEnd.city.partials.break_glass_enter_modal', [
                    'breakGlassSchoolId' => $school->id,
                    'breakGlassSchoolName' => $school->school_name,
                ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            </div>
        </header>

        <form class="sch-filters" method="GET" action="<?php echo e(route('city.schools.show', $school->id)); ?>">
            <div>
                <label for="sch-date">Date</label>
                <input id="sch-date" type="date" name="date" value="<?php echo e($date); ?>">
            </div>
            <div>
                <label for="sch-year">Academic year</label>
                <select id="sch-year" name="academic_year">
                    <option value="">Current year</option>
                    <?php $__currentLoopData = $academicYearOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $year): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($year); ?>" <?php echo e((string)$academicYear === (string)$year ? 'selected' : ''); ?>><?php echo e($year); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label for="sch-term">Exam term</label>
                <select id="sch-term" name="exam_term">
                    <option value="">Latest term with results</option>
                    <?php $__currentLoopData = $examTermOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($term); ?>" <?php echo e((string)$examTerm === (string)$term ? 'selected' : ''); ?>><?php echo e($term); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label for="sch-class">Class</label>
                <select id="sch-class" name="class_name">
                    <option value="">All classes</option>
                    <?php $__currentLoopData = $classOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $classOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($classOption); ?>" <?php echo e((string)$className === (string)$classOption ? 'selected' : ''); ?>><?php echo e($classOption); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div>
                <label for="sch-gender">Gender</label>
                <select id="sch-gender" name="gender">
                    <option value="">All students</option>
                    <option value="male" <?php echo e($gender === 'male' ? 'selected' : ''); ?>>Male</option>
                    <option value="female" <?php echo e($gender === 'female' ? 'selected' : ''); ?>>Female</option>
                </select>
            </div>
            <button type="submit">Apply</button>
            <a class="sch-reset" href="<?php echo e(route('city.schools.show', $school->id)); ?>">Reset</a>
        </form>

        <section class="sch-strip" aria-label="School figures">
            <div class="sch-stat">
                <span>Active students</span>
                <strong><?php echo e($daily ? number_format($daily->students_active) : '—'); ?></strong>
                <em><?php echo e($daily ? number_format($daily->students_total).' on roll' : ''); ?></em>
            </div>
            <div class="sch-stat">
                <span>Teachers</span>
                <strong><?php echo e($daily ? number_format($daily->teachers_total) : '—'); ?></strong>
                <em><?php echo e($daily && $daily->studentTeacherRatio() !== null ? $daily->studentTeacherRatio().' students each' : 'No teacher records'); ?></em>
            </div>
            <div class="sch-stat">
                <span>Other staff</span>
                <strong><?php echo e($daily ? number_format($daily->staff_total) : '—'); ?></strong>
                <em><?php echo e($daily ? number_format($daily->parents_total).' parents' : ''); ?></em>
            </div>
            <div class="sch-stat">
                <span>Student attendance</span>
                <strong><?php echo e($daily && $daily->attendanceRate() !== null ? $daily->attendanceRate().'%' : '—'); ?></strong>
                <em><?php echo e($daily && $daily->attendance_7d_total ? '7-day '.$daily->attendance7dRate().'%' : \Carbon\Carbon::parse($date)->format('d M Y')); ?></em>
            </div>
            <div class="sch-stat">
                <span>Staff attendance</span>
                <strong><?php echo e($staffDay['rate'] !== null ? $staffDay['rate'].'%' : '—'); ?></strong>
                <em><?php echo e($teacherDay['rate'] !== null ? 'Teachers '.$teacherDay['rate'].'%' : 'No staff register'); ?></em>
            </div>
            <div class="sch-stat">
                <span>Average GPA</span>
                <strong><?php echo e($exam && $exam->hasResults() ? number_format($exam->avg_gpa, 2) : '—'); ?></strong>
                <em><?php echo e($exam && $exam->exams_pass_rate !== null ? 'Pass '.number_format($exam->exams_pass_rate, 1).'%' : 'No results this year'); ?></em>
            </div>
        </section>

        <div class="sch-grid">
            <section class="sch-card">
                <h2>Classes</h2>
                <p class="lead">Active students in <?php echo e($academicLabel); ?>, split by gender. The bar length follows the largest class.</p>
                <div class="sch-legend">
                    <span><i class="sch-dot" style="background:#245c4a"></i>Male</span>
                    <span><i class="sch-dot" style="background:#c4a574"></i>Female</span>
                    <span><i class="sch-dot" style="background:#d5e3db"></i>Gender not recorded</span>
                </div>
                <?php $__empty_1 = true; $__currentLoopData = $classes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $known = $row['male'] + $row['female'];
                        $other = max(0, $row['students'] - $known);
                        $width = round(($row['students'] / $maxClass) * 100, 1);
                        $maleW = $row['students'] ? round(($row['male'] / $row['students']) * 100, 1) : 0;
                        $femaleW = $row['students'] ? round(($row['female'] / $row['students']) * 100, 1) : 0;
                        $otherW = $row['students'] ? round(($other / $row['students']) * 100, 1) : 0;
                    ?>
                    <div class="sch-class">
                        <b title="<?php echo e($row['class_name']); ?>"><?php echo e($row['class_name']); ?><small><?php echo e($row['sections']); ?> <?php echo e($row['sections'] === 1 ? 'section' : 'sections'); ?></small></b>
                        <div class="sch-mix" title="Male <?php echo e($row['male']); ?>, female <?php echo e($row['female']); ?>">
                            <div class="sch-mix-fill" style="width: <?php echo e($width); ?>%">
                                <i class="m" style="width: <?php echo e($maleW); ?>%"></i>
                                <i class="f" style="width: <?php echo e($femaleW); ?>%"></i>
                                <i class="o" style="width: <?php echo e($otherW); ?>%"></i>
                            </div>
                        </div>
                        <span class="n"><?php echo e(number_format($row['students'])); ?></span>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="sch-empty">No class enrolment for this year and filter.</p>
                <?php endif; ?>
                <?php if($status['unassigned'] > 0): ?>
                    <p class="sch-empty" style="margin-top:8px;"><?php echo e(number_format($status['unassigned'])); ?> active students are not placed in a class.</p>
                <?php endif; ?>
            </section>

            <section class="sch-card">
                <h2>Students</h2>
                <p class="lead">Gender and enrolment status for the selected filters.</p>
                <?php if($genderTotal): ?>
                    <div class="sch-split" aria-hidden="true">
                        <i class="m" style="width: <?php echo e($maleShare); ?>%; background:#245c4a;"></i>
                        <i class="f" style="width: <?php echo e(100 - $maleShare); ?>%; background:#c4a574;"></i>
                    </div>
                <?php endif; ?>
                <div class="sch-kv"><span>Male</span><strong><?php echo e($daily ? number_format($daily->students_male) : '—'); ?><?php echo e($genderTotal ? ' · '.$maleShare.'%' : ''); ?></strong></div>
                <div class="sch-kv"><span>Female</span><strong><?php echo e($daily ? number_format($daily->students_female) : '—'); ?><?php echo e($genderTotal ? ' · '.round(100 - $maleShare, 1).'%' : ''); ?></strong></div>
                <div class="sch-kv"><span>Active</span><strong><?php echo e(number_format($status['active'])); ?></strong></div>
                <div class="sch-kv"><span>Inactive</span><strong><?php echo e(number_format($status['inactive'])); ?></strong></div>
                <div class="sch-kv"><span>Parents linked</span><strong><?php echo e($daily ? number_format($daily->parents_total) : '—'); ?></strong></div>
                <div class="sch-kv"><span>Classes / sections</span><strong><?php echo e($daily ? number_format($daily->classes_total).' / '.number_format($daily->sections_total) : '—'); ?></strong></div>
            </section>
        </div>

        <div class="sch-pair">
            <section class="sch-card">
                <h2>Student attendance</h2>
                <p class="lead"><?php echo e(\Carbon\Carbon::parse($date)->format('d M Y')); ?> and the previous 30 days. Grey days have no register.</p>
                <div class="sch-kv"><span>Present / marked</span><strong><?php echo e($daily ? number_format($daily->attendance_present).' / '.number_format($daily->attendance_total) : '—'); ?></strong></div>
                <div class="sch-kv"><span>Selected day</span><strong><?php echo e($daily && $daily->attendanceRate() !== null ? $daily->attendanceRate().'%' : '—'); ?></strong></div>
                <div class="sch-kv"><span>Last 7 days</span><strong><?php echo e($daily && $daily->attendance7dRate() !== null ? $daily->attendance7dRate().'%' : '—'); ?></strong></div>
                <div class="sch-trend" style="margin-top:12px;">
                    <?php $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $rate = $row->attendanceRate(); ?>
                        <div title="<?php echo e(\Carbon\Carbon::parse($row->metric_date)->format('d M')); ?>: <?php echo e($rate !== null ? $rate.'%' : 'No register'); ?>">
                            <i class="<?php echo e($rate !== null ? 'on' : ''); ?>" style="height: <?php echo e($rate !== null ? max(8, $rate) : 4); ?>%"></i>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="sch-scale">
                    <span><?php echo e(\Carbon\Carbon::parse($trend->first()->metric_date ?? $date)->format('d M')); ?></span>
                    <span><?php echo e(\Carbon\Carbon::parse($date)->format('d M')); ?></span>
                </div>
            </section>
            <section class="sch-card">
                <h2>Staff attendance</h2>
                <p class="lead">Present includes late. Holidays are left out of the rate.<?php echo e($className !== '' ? ' Limited to teachers of the selected class.' : ''); ?></p>
                <div class="sch-kv"><span>All staff, this day</span><strong><?php echo e($staffDay['rate'] !== null ? $staffDay['rate'].'%' : '—'); ?></strong></div>
                <div class="sch-kv"><span>Present / late / absent</span><strong><?php echo e($staffDay['present']); ?> / <?php echo e($staffDay['late']); ?> / <?php echo e($staffDay['absent']); ?></strong></div>
                <div class="sch-kv"><span>Teachers, this day</span><strong><?php echo e($teacherDay['rate'] !== null ? $teacherDay['rate'].'%' : '—'); ?></strong></div>
                <div class="sch-kv"><span>All staff, 7 days</span><strong><?php echo e($staffWeek['rate'] !== null ? $staffWeek['rate'].'%' : '—'); ?></strong></div>
                <div class="sch-trend staff" style="margin-top:12px;">
                    <?php $__currentLoopData = $staffTrend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div title="<?php echo e(\Carbon\Carbon::parse($row->date)->format('d M')); ?>: <?php echo e($row->rate !== null ? $row->rate.'%' : 'No register'); ?>">
                            <i class="<?php echo e($row->rate !== null ? 'on' : ''); ?>" style="height: <?php echo e($row->rate !== null ? max(8, $row->rate) : 4); ?>%"></i>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="sch-scale">
                    <span><?php echo e(\Carbon\Carbon::parse($staffTrend->first()->date ?? $date)->format('d M')); ?></span>
                    <span><?php echo e(\Carbon\Carbon::parse($date)->format('d M')); ?></span>
                </div>
            </section>
        </div>

        <div class="sch-grid">
            <section class="sch-card">
                <h2>Staff</h2>
                <p class="lead">Active staff at this school<?php echo e($className !== '' ? '. Teacher count is for the selected class.' : '.'); ?></p>
                <?php $__empty_1 = true; $__currentLoopData = $profile['staff']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $role): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="sch-kv"><span><?php echo e($role['name']); ?></span><strong><?php echo e(number_format($role['total'])); ?></strong></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="sch-empty">No active staff records.</p>
                <?php endif; ?>
            </section>
            <section class="sch-card">
                <h2>Fees</h2>
                <p class="lead">Collected for the filtered students. Due is assigned fees minus payments and discounts.</p>
                <div class="sch-kv"><span>Collected on <?php echo e(\Carbon\Carbon::parse($date)->format('d M')); ?></span><strong><?php echo e($daily ? number_format($daily->fees_collected, 0) : '—'); ?></strong></div>
                <div class="sch-kv"><span>Collected this month</span><strong><?php echo e($daily ? number_format($daily->fees_mtd ?? 0, 0) : '—'); ?></strong></div>
                <div class="sch-kv"><span>Still due</span><strong><?php echo e($daily ? number_format($daily->fees_due, 0) : '—'); ?></strong></div>
                <?php if($promo && $promo->hasData()): ?>
                    <div class="sch-kv"><span>Promotion rate</span><strong><?php echo e(number_format($promo->promotion_rate, 1)); ?>%</strong></div>
                <?php else: ?>
                    <div class="sch-kv"><span>Promotion</span><strong>No records for this year</strong></div>
                <?php endif; ?>
            </section>
        </div>

        <section class="sch-card" style="margin-bottom:14px;">
            <h2>Exam terms</h2>
            <p class="lead">
                <?php if($exam && $exam->hasResults()): ?>
                    Selected term: <?php echo e($exam->exam_type_title); ?>

                    <?php if($exam->academic_year): ?> (<?php echo e($exam->academic_year); ?>) <?php endif; ?>
                    · <?php echo e(number_format($exam->students_examined)); ?> examined
                    · average marks <?php echo e($exam->avg_marks_percent !== null ? number_format($exam->avg_marks_percent, 1).'%' : '—'); ?>

                    · fail <?php echo e($exam->exams_fail_rate !== null ? number_format($exam->exams_fail_rate, 1).'%' : '—'); ?>

                    · distinction <?php echo e($exam->distinction_rate !== null ? number_format($exam->distinction_rate, 1).'%' : '—'); ?>

                <?php else: ?>
                    No exam results are stored for the selected academic year and term.
                <?php endif; ?>
            </p>
            <div class="sch-table-wrap">
                <table class="sch-table">
                    <thead>
                        <tr>
                            <th>Year</th>
                            <th>Term</th>
                            <th class="num">Examined</th>
                            <th class="num">GPA</th>
                            <th class="num">Marks</th>
                            <th class="num">Pass</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $examHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e($row->academic_year ?: '—'); ?> <?php echo e($row->academic_title); ?></td>
                                <td><?php echo e($row->exam_type_title); ?></td>
                                <td class="num"><?php echo e(number_format($row->students_examined)); ?></td>
                                <td class="num"><?php echo e($row->avg_gpa !== null ? number_format($row->avg_gpa, 2) : '—'); ?></td>
                                <td class="num"><?php echo e($row->avg_marks_percent !== null ? number_format($row->avg_marks_percent, 1).'%' : '—'); ?></td>
                                <td class="num"><?php echo e($row->exams_pass_rate !== null ? number_format($row->exams_pass_rate, 1).'%' : '—'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="6">None for this selection.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="sch-pair">
            <section class="sch-card">
                <h2>Top students by class</h2>
                <p class="lead">Up to five students in each class for the selected exam term.</p>
                <?php $__empty_1 = true; $__currentLoopData = $topByClass; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupName => $rows): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <h3 style="margin:14px 0 6px; font-size:14px; color:#1c3b2e;"><?php echo e($groupName); ?></h3>
                    <div class="sch-table-wrap">
                        <table class="sch-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student</th>
                                    <th>Section</th>
                                    <th class="num">GPA</th>
                                    <th class="num">Marks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td><?php echo e($row->position); ?></td>
                                        <td><?php echo e($row->student_name ?: '—'); ?><br><small style="color:#6b7c72"><?php echo e($row->admission_no ?: 'No admission no.'); ?></small></td>
                                        <td><?php echo e($row->section_name ?: '—'); ?></td>
                                        <td class="num"><?php echo e(number_format($row->gpa, 2)); ?></td>
                                        <td class="num"><?php echo e(number_format($row->total_mark, 1)); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="sch-empty">No ranked results for this term.</p>
                <?php endif; ?>
            </section>
            <section class="sch-card">
                <h2>Promotion by class</h2>
                <p class="lead">From promotion records for <?php echo e($academicLabel); ?>.</p>
                <div class="sch-table-wrap">
                    <table class="sch-table">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th class="num">Promoted</th>
                                <th class="num">Repeated</th>
                                <th class="num">Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $byClass = optional($promo)->by_class ?? []; ?>
                            <?php $__empty_1 = true; $__currentLoopData = $byClass; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e($row['class_name'] ?? '—'); ?></td>
                                    <td class="num"><?php echo e($row['promoted'] ?? 0); ?></td>
                                    <td class="num"><?php echo e($row['failed'] ?? 0); ?></td>
                                    <td class="num"><?php echo e(isset($row['rate']) && $row['rate'] !== null ? $row['rate'].'%' : '—'); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="4">No promotion records for this academic year.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <h2 style="margin-top:18px;">Registers with activity</h2>
                <p class="lead">Student attendance and fees on days that have a record.</p>
                <div class="sch-table-wrap">
                    <table class="sch-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th class="num">Present</th>
                                <th class="num">Marked</th>
                                <th class="num">Rate</th>
                                <th class="num">Fees</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $activeDays->reverse()->take(12); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e(\Carbon\Carbon::parse($row->metric_date)->format('d M Y')); ?></td>
                                    <td class="num"><?php echo e(number_format($row->attendance_present)); ?></td>
                                    <td class="num"><?php echo e(number_format($row->attendance_total)); ?></td>
                                    <td class="num"><?php echo e($row->attendanceRate() !== null ? $row->attendanceRate().'%' : '—'); ?></td>
                                    <td class="num"><?php echo e(number_format($row->fees_collected, 0)); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="5">No student attendance or fees in the last 30 days.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('script'); ?>
    <script>
        $(function () {
            if (window.location.hash === '#delete-school') {
                $('#cityDeleteSchoolModal').modal('show');
            }
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH C:\xampp\htdocs\Multi-School-Management-System\resources\views/backEnd/city/school-show.blade.php ENDPATH**/ ?>