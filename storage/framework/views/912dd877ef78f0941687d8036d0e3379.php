<?php $__env->startSection('title'); ?>
    <?php echo e($school->school_name); ?>

<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-6">
                    <h1><?php echo e($school->school_name); ?></h1>
                    <p class="mb-0"><?php echo e($school->domain); ?> <?php if($school->organization): ?> · <?php echo e($school->organization->name); ?> <?php endif; ?></p>
                </div>
                <div class="col-lg-6 text-right mt-10">
                    <a href="<?php echo e(route('city.dashboard', ['date' => $date, 'academic_year' => $academicYear, 'exam_term' => $examTerm])); ?>" class="primary-btn small fix-gr-bg">Dashboard</a>
                    <a href="<?php echo e(route('city.schools')); ?>" class="primary-btn small fix-gr-bg">All schools</a>
                    <?php if(!empty($canManage) && userPermission('city.schools.configure') && (int)$school->id !== cityPlatformSchoolId()): ?>
                        <a href="<?php echo e(route('city.schools.configure', $school->id)); ?>" class="primary-btn small tr-bg">Edit</a>
                    <?php endif; ?>
                    <?php echo $__env->make('backEnd.city.partials.school_delete_modal', ['school' => $school, 'canManage' => $canManage ?? false, 'studentCount' => $studentCount ?? 0], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    <?php echo $__env->make('backEnd.city.partials.break_glass_enter_modal', [
                        'breakGlassSchoolId' => $school->id,
                        'breakGlassSchoolName' => $school->school_name,
                    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                </div>
            </div>
        </div>
    </section>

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

    <section class="admin-visitor-area">
        <div class="container-fluid p-0">
            <div class="white-box mb-20">
                <form method="GET" action="<?php echo e(route('city.schools.show', $school->id)); ?>" class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-10">
                        <label class="primary_input_label">Metrics date</label>
                        <input class="primary-input form-control" type="date" name="date" value="<?php echo e($date); ?>">
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <label class="primary_input_label">Academic year</label>
                        <select class="primary-input form-control" name="academic_year">
                            <option value="">Current year</option>
                            <?php $__currentLoopData = $academicYearOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $year): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($year); ?>" <?php echo e((string)$academicYear === (string)$year ? 'selected' : ''); ?>><?php echo e($year); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <label class="primary_input_label">Exam term</label>
                        <select class="primary-input form-control" name="exam_term">
                            <option value="">Latest term with results</option>
                            <?php $__currentLoopData = $examTermOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($term); ?>" <?php echo e((string)$examTerm === (string)$term ? 'selected' : ''); ?>><?php echo e($term); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6 mb-10">
                        <button type="submit" class="primary-btn small fix-gr-bg">Apply</button>
                    </div>
                </form>
            </div>

            <div class="row">
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($daily->students_active ?? '—'); ?></h3>
                        <p>Active students</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($daily && $daily->studentTeacherRatio() !== null ? $daily->studentTeacherRatio().' : 1' : '—'); ?></h3>
                        <p>Student–teacher</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($daily && $daily->attendanceRate() !== null ? $daily->attendanceRate().'%' : '—'); ?></h3>
                        <p>Attendance</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($exam && $exam->hasResults() ? number_format($exam->avg_gpa, 2) : '—'); ?></h3>
                        <p>Avg GPA <?php echo e(optional($exam)->exam_type_title); ?></p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($exam && $exam->exams_pass_rate !== null ? number_format($exam->exams_pass_rate, 1).'%' : '—'); ?></h3>
                        <p>Pass rate</p>
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-20">
                    <div class="white-box text-center">
                        <h3><?php echo e($promo && $promo->hasData() ? number_format($promo->promotion_rate, 1).'%' : '—'); ?></h3>
                        <p>Promotion rate</p>
                    </div>
                </div>
            </div>

            <?php if($exam && $exam->hasResults()): ?>
                <div class="white-box mb-20">
                    <h4 class="mb-10">Exam snapshot — <?php echo e($exam->exam_type_title); ?> (<?php echo e($exam->academic_year); ?> <?php echo e($exam->academic_title); ?>)</h4>
                    <p class="mb-0">
                        Examined <?php echo e($exam->students_examined); ?>

                        · completeness <?php echo e($exam->result_completeness !== null ? $exam->result_completeness.'%' : '—'); ?>

                        · avg marks <?php echo e($exam->avg_marks_percent !== null ? number_format($exam->avg_marks_percent, 1).'%' : '—'); ?>

                        · fail rate <?php echo e($exam->exams_fail_rate !== null ? number_format($exam->exams_fail_rate, 1).'%' : '—'); ?>

                        · distinction <?php echo e($exam->distinction_rate !== null ? number_format($exam->distinction_rate, 1).'%' : '—'); ?>

                    </p>
                </div>
            <?php else: ?>
                <div class="alert alert-info">No exam data for this school in the selected year/term. Rank is excluded; the comparison table shows —.</div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-6 mb-20">
                    <div class="white-box">
                        <h4 class="mb-20">Last 30 days</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Students</th>
                                        <th>Attendance</th>
                                        <th>Fees</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $__empty_1 = true; $__currentLoopData = $trend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <tr>
                                            <td><?php echo e(optional($row->metric_date)->toDateString() ?? $row->metric_date); ?></td>
                                            <td><?php echo e($row->students_active); ?></td>
                                            <td><?php echo e($row->attendanceRate() !== null ? $row->attendanceRate().'%' : '—'); ?></td>
                                            <td><?php echo e(number_format($row->fees_collected, 2)); ?></td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr><td colspan="4">No daily snapshots yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 mb-20">
                    <div class="white-box">
                        <h4 class="mb-20">Promotion by class</h4>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Class</th>
                                        <th>Promoted</th>
                                        <th>Failed / repeat</th>
                                        <th>Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $byClass = optional($promo)->by_class ?? []; ?>
                                    <?php $__empty_1 = true; $__currentLoopData = $byClass; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                        <tr>
                                            <td><?php echo e($row['class_name'] ?? '—'); ?></td>
                                            <td><?php echo e($row['promoted'] ?? 0); ?></td>
                                            <td><?php echo e($row['failed'] ?? 0); ?></td>
                                            <td><?php echo e(isset($row['rate']) && $row['rate'] !== null ? $row['rate'].'%' : '—'); ?></td>
                                        </tr>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                        <tr><td colspan="4">No promotion records for this academic year.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="white-box mb-20">
                <h4 class="mb-20">Top 5 students per class</h4>
                <?php $__empty_1 = true; $__currentLoopData = $topByClass; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $className => $rows): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <h5 class="mt-20"><?php echo e($className); ?></h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Student</th>
                                    <th>Admission no</th>
                                    <th>Section</th>
                                    <th>GPA</th>
                                    <th>Total marks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <tr>
                                        <td><?php echo e($row->position); ?></td>
                                        <td><?php echo e($row->student_name); ?></td>
                                        <td><?php echo e($row->admission_no ?: '—'); ?></td>
                                        <td><?php echo e($row->section_name ?: '—'); ?></td>
                                        <td><?php echo e(number_format($row->gpa, 2)); ?></td>
                                        <td><?php echo e(number_format($row->total_mark, 1)); ?></td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="mb-0">No top-performer snapshot for this exam term.</p>
                <?php endif; ?>
            </div>

            <div class="white-box">
                <h4 class="mb-20">Exam terms on file</h4>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Year</th>
                                <th>Term</th>
                                <th>Examined</th>
                                <th>Avg GPA</th>
                                <th>Avg %</th>
                                <th>Pass rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $examHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td><?php echo e($row->academic_year); ?> <?php echo e($row->academic_title); ?></td>
                                    <td><?php echo e($row->exam_type_title); ?></td>
                                    <td><?php echo e($row->students_examined); ?></td>
                                    <td><?php echo e($row->avg_gpa !== null ? number_format($row->avg_gpa, 2) : '—'); ?></td>
                                    <td><?php echo e($row->avg_marks_percent !== null ? number_format($row->avg_marks_percent, 1).'%' : '—'); ?></td>
                                    <td><?php echo e($row->exams_pass_rate !== null ? number_format($row->exams_pass_rate, 1).'%' : '—'); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr><td colspan="6">None yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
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

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/mmcityue/public_html/resources/views/backEnd/city/school-show.blade.php ENDPATH**/ ?>