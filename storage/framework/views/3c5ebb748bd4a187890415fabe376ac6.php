<?php
    $showEthiopia = function (string $field) {
        return is_show($field);
    };
    $label = function (string $group, $value) {
        if ($value === null || $value === '') {
            return '';
        }
        return config("student_ethiopia.{$group}.{$value}", $value);
    };
?>

<?php if($showEthiopia('admission_type')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.admission_type'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e($label('admission_types', @$student_detail->admission_type)); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('middle_name')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.middle_name'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->middle_name); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('disability')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.disability'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e($label('disability_options', @$student_detail->disability)); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('disability') || $showEthiopia('disability_description')): ?>
    <?php if(@$student_detail->disability === 'yes' || @$student_detail->disability_description): ?>
        <div class="single-info">
            <div class="row">
                <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.disability_description'); ?></div></div>
                <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->disability_description); ?></div></div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php if($showEthiopia('country_of_birth')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.country_of_birth'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->country_of_birth); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('region_of_birth')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.region_of_birth'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->region_of_birth); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('zone_of_birth')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.zone_of_birth'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->zone_of_birth); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('woreda_of_birth')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.woreda_of_birth'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->woreda_of_birth); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('nationality')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.nationality'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->nationality); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('region')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.region'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->region); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('zone')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.zone'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->zone); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('woreda')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.woreda'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->woreda); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('kebele')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.kebele'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->kebele); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('area')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.area'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e(@$student_detail->area); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('student_economic_status')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.student_economic_status'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e($label('economic_status', @$student_detail->student_economic_status)); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php if($showEthiopia('parent_status')): ?>
    <div class="single-info">
        <div class="row">
            <div class="col-lg-5 col-md-6"><div class=""><?php echo app('translator')->get('student.parent_status'); ?></div></div>
            <div class="col-lg-7 col-md-7"><div class=""><?php echo e($label('parent_status', @$student_detail->parent_status)); ?></div></div>
        </div>
    </div>
<?php endif; ?>
<?php /**PATH /home/mmcityue/public_html/resources/views/backEnd/studentInformation/partials/ethiopia_profile_fields.blade.php ENDPATH**/ ?>