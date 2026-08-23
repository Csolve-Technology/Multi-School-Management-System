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
                    <a href="<?php echo e(route('city.export', ['date' => $date, 'academic_year' => $academicYear, 'exam_term' => $examTerm])); ?>" class="primary-btn small fix-gr-bg">Export CSV</a>
                    <a href="<?php echo e(route('city.audit')); ?>" class="primary-btn small fix-gr-bg">Break-glass audit</a>
                </div>
            </div>
        </div>
    </section>

    <?php if(!empty($usingLatestFallback)): ?>
        <div class="alert alert-info">
            No snapshot for <strong><?php echo e($date); ?></strong>. Showing the latest stored metrics per school.
            Run <code>php artisan city:aggregate-metrics --date=<?php echo e($date); ?></code> to fill this date.
        </div>
    <?php endif; ?>

    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box mb-20">
                <form method="GET" action="<?php echo e(route('city.dashboard')); ?>" class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-10">
                        <div class="primary_input">
                            <label class="primary_input_label">Metrics date</label>
                            <input class="primary-input form-control" type="date" name="date" value="<?php echo e($date); ?>">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <div class="primary_input">
                            <label class="primary_input_label">Academic year</label>
                            <select class="primary-input form-control" name="academic_year">
                                <option value="">Each school’s current year</option>
                                <?php $__currentLoopData = $academicYearOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $year): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($year); ?>" <?php echo e((string)$academicYear === (string)$year ? 'selected' : ''); ?>><?php echo e($year); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <div class="primary_input">
                            <label class="primary_input_label">Exam term</label>
                            <select class="primary-input form-control" name="exam_term">
                                <option value="">Latest term with results</option>
                                <?php $__currentLoopData = $examTermOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($term); ?>" <?php echo e((string)$examTerm === (string)$term ? 'selected' : ''); ?>><?php echo e($term); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <button type="submit" class="primary-btn small fix-gr-bg">Apply</button>
                    </div>
                </form>
            </div>

            <div class="row">
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['schools']); ?></h3>
                        <p>Schools</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['students_active']); ?></h3>
                        <p>Active students</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['teachers_total']); ?></h3>
                        <p>Teachers</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['staff_total']); ?></h3>
                        <p>Other staff</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['attendance_rate'] !== null ? $totals['attendance_rate'].'%' : '—'); ?></h3>
                        <p>Attendance (day)</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['attendance_7d_rate'] !== null ? $totals['attendance_7d_rate'].'%' : '—'); ?></h3>
                        <p>Attendance (7-day)</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['avg_gpa'] !== null ? number_format($totals['avg_gpa'], 2) : '—'); ?></h3>
                        <p>Avg GPA</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['avg_marks_percent'] !== null ? number_format($totals['avg_marks_percent'], 1).'%' : '—'); ?></h3>
                        <p>Avg marks</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['exams_pass_rate'] !== null ? number_format($totals['exams_pass_rate'], 1).'%' : '—'); ?></h3>
                        <p>Pass rate</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($totals['promotion_rate'] !== null ? number_format($totals['promotion_rate'], 1).'%' : '—'); ?></h3>
                        <p>Promotion rate</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e(number_format($totals['fees_collected_mtd'], 2)); ?></h3>
                        <p>Fees collected (MTD)</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 col-sm-6 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e(number_format($totals['fees_due'], 2)); ?></h3>
                        <p>Fees due</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by result</p>
                        <h4><?php echo e($glance['result']['school'] ?? '—'); ?></h4>
                        <small><?php echo e(isset($glance['result']['value']) ? number_format($glance['result']['value'], 2).' GPA' : ''); ?></small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by promotion</p>
                        <h4><?php echo e($glance['promotion']['school'] ?? '—'); ?></h4>
                        <small><?php echo e(isset($glance['promotion']['value']) ? number_format($glance['promotion']['value'], 1).'%' : ''); ?></small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by attendance</p>
                        <h4><?php echo e($glance['attendance']['school'] ?? '—'); ?></h4>
                        <small><?php echo e(isset($glance['attendance']['value']) ? $glance['attendance']['value'].'%' : ''); ?></small>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-20">
                    <div class="white-box">
                        <p class="mb-0">#1 by enrolment</p>
                        <h4><?php echo e($glance['size']['school'] ?? '—'); ?></h4>
                        <small><?php echo e(isset($glance['size']['value']) ? $glance['size']['value'].' students' : ''); ?></small>
                    </div>
                </div>
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">School comparison</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>School</th>
                                        <th>Students</th>
                                        <th>Teachers</th>
                                        <th>Staff</th>
                                        <th>Ratio</th>
                                        <th>Attendance</th>
                                        <th>Avg result</th>
                                        <th>Pass rate</th>
                                        <th>Result rank</th>
                                        <th>Promotion</th>
                                        <th>Promo rank</th>
                                        <th>Fees MTD / due</th>
                                        <th>Status</th>
                                        <th>Break-glass</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $metrics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <?php
                                            $exam = $examBySchool->get($m->school_id);
                                            $promo = $promoBySchool->get($m->school_id);
                                            $hasExam = $exam && $exam->hasResults();
                                            $hasPromo = $promo && $promo->hasData();
                                            $flags = [];
                                            if ($m->attendanceBelowThreshold()) { $flags[] = 'Attendance < 80%'; }
                                            if (!$hasExam) { $flags[] = 'No exam data'; }
                                            elseif ($exam->exams_pass_rate !== null && $exam->exams_pass_rate < 50) { $flags[] = 'Pass rate < 50%'; }
                                            if ($hasPromo && $promo->promotion_rate < 70) { $flags[] = 'Promotion < 70%'; }
                                        ?>
                                        <tr <?php if($flags): ?> class="table-warning" <?php endif; ?>>
                                            <td>
                                                <a href="<?php echo e(route('city.schools.show', ['schoolId' => $m->school_id, 'date' => $date, 'academic_year' => $academicYear, 'exam_term' => $examTerm])); ?>">
                                                    <?php echo e(optional($m->school)->school_name); ?>

                                                </a>
                                                <?php if(optional($m->school)->domain): ?>
                                                    <br><small><?php echo e($m->school->domain); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e($m->students_active); ?> / <?php echo e($m->students_total); ?></td>
                                            <td><?php echo e($m->teachers_total); ?></td>
                                            <td><?php echo e($m->staff_total); ?></td>
                                            <td><?php echo e($m->studentTeacherRatio() !== null ? $m->studentTeacherRatio().' : 1' : '—'); ?></td>
                                            <td>
                                                <?php if($m->attendance_total): ?>
                                                    <?php echo e($m->attendanceRate()); ?>%
                                                    <?php if($m->attendance_7d_total): ?>
                                                        <br><small>7d <?php echo e($m->attendance7dRate()); ?>%</small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($hasExam): ?>
                                                    <?php echo e(number_format($exam->avg_gpa, 2)); ?> GPA
                                                    <?php if($exam->avg_marks_percent !== null): ?>
                                                        <br><small><?php echo e(number_format($exam->avg_marks_percent, 1)); ?>%</small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e($hasExam && $exam->exams_pass_rate !== null ? number_format($exam->exams_pass_rate, 1).'%' : '—'); ?></td>
                                            <td><?php echo e($ranks['result'][$m->school_id] ?? '—'); ?></td>
                                            <td><?php echo e($hasPromo && $promo->promotion_rate !== null ? number_format($promo->promotion_rate, 1).'%' : '—'); ?></td>
                                            <td><?php echo e($ranks['promotion'][$m->school_id] ?? '—'); ?></td>
                                            <td>
                                                <?php echo e(number_format($feesMtdBySchool[$m->school_id] ?? 0, 2)); ?>

                                                <br><small>due <?php echo e(number_format($m->fees_due, 2)); ?></small>
                                            </td>
                                            <td>
                                                <?php $__empty_2 = true; $__currentLoopData = $flags; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $flag): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_2 = false; ?>
                                                    <small><?php echo e($flag); ?></small><?php if(!$loop->last): ?><br><?php endif; ?>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_2): ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo $__env->make('backEnd.city.partials.break_glass_enter_modal', [
                                                    'breakGlassSchoolId' => $m->school_id,
                                                    'breakGlassSchoolName' => optional($m->school)->school_name,
                                                ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr>
                                            <td colspan="14">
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

            <div class="row mt-20">
                <?php $__currentLoopData = ['result' => 'Result (GPA)', 'promotion' => 'Promotion', 'attendance' => 'Attendance', 'students' => 'Enrolment', 'teachers' => 'Teachers']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="col-lg-4 col-md-6 mb-20">
                        <div class="white-box">
                            <h5 class="mb-15"><?php echo e($label); ?></h5>
                            <p class="mb-5"><strong>Top</strong></p>
                            <ol class="pl-20 mb-15">
                                <?php $__empty_1 = true; $__currentLoopData = $rankBoards[$key]['top']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <li>#<?php echo e($row['rank']); ?> <?php echo e($row['school']); ?> — <?php echo e($row['value']); ?></li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <li>—</li>
                                <?php endif; ?>
                            </ol>
                            <p class="mb-5"><strong>Bottom</strong></p>
                            <ol class="pl-20 mb-0">
                                <?php $__empty_1 = true; $__currentLoopData = $rankBoards[$key]['bottom']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <li>#<?php echo e($row['rank']); ?> <?php echo e($row['school']); ?> — <?php echo e($row['value']); ?></li>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <li>—</li>
                                <?php endif; ?>
                            </ol>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">City top 5 students (selected exam term)</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Student</th>
                                        <th>Admission no</th>
                                        <th>School</th>
                                        <th>Class</th>
                                        <th>GPA</th>
                                        <th>Total marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $cityTop5; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <tr>
                                            <td><?php echo e($i + 1); ?></td>
                                            <td><?php echo e($row->student_name); ?></td>
                                            <td><?php echo e($row->admission_no ?: '—'); ?></td>
                                            <td><?php echo e(optional($row->school)->school_name); ?></td>
                                            <td><?php echo e($row->class_name); ?><?php echo e($row->section_name ? ' / '.$row->section_name : ''); ?></td>
                                            <td><?php echo e(number_format($row->gpa, 2)); ?></td>
                                            <td><?php echo e(number_format($row->total_mark, 1)); ?></td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr><td colspan="7">No exam snapshots yet. Run <code>php artisan city:aggregate-metrics</code>.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-20">
                <div class="col-lg-12">
                    <div class="white-box">
                        <h4 class="mb-20">Last 30 days (city totals)</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Active students</th>
                                        <th>Teachers</th>
                                        <th>Other staff</th>
                                        <th>Attendance</th>
                                        <th>Fees collected</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <tr>
                                            <td><?php echo e(\Carbon\Carbon::parse($row->metric_date)->toDateString()); ?></td>
                                            <td><?php echo e($row->students_active); ?></td>
                                            <td><?php echo e($row->teachers_total); ?></td>
                                            <td><?php echo e($row->staff_total); ?></td>
                                            <td>
                                                <?php if($row->attendance_total): ?>
                                                    <?php echo e(round(($row->attendance_present / $row->attendance_total) * 100, 1)); ?>%
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e(number_format($row->fees_collected, 2)); ?></td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr>
                                            <td colspan="6">
                                                No trend yet. Backfill with
                                                <code>php artisan city:aggregate-metrics --days=30</code>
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