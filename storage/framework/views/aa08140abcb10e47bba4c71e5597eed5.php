<?php $__env->startSection('title'); ?>
    <?php echo app('translator')->get('inventory.supplier_list'); ?>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('mainContent'); ?>
    <?php $__env->startPush('css'); ?>
        <style>
            .invalid-feedback {
                display: inline-block !important;
            }
        </style>
    <?php $__env->stopPush(); ?>
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1><?php echo app('translator')->get('inventory.supplier_list'); ?></h1>
                <div class="bc-pages">
                    <a href="<?php echo e(route('dashboard')); ?>"><?php echo app('translator')->get('common.dashboard'); ?></a>
                    <a href="#"><?php echo app('translator')->get('inventory.inventory'); ?></a>
                    <a href="#"><?php echo app('translator')->get('inventory.supplier_list'); ?></a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area up_st_admin_visitor">
        <div class="container-fluid p-0">
            <?php if(isset($editData)): ?>
                <?php if(userPermission('suppliers-store')): ?>
                    <div class="row">
                        <div class="offset-lg-10 col-lg-2 text-right col-md-12 mb-20">
                            <a href="<?php echo e(route('suppliers')); ?>" class="primary-btn small fix-gr-bg">
                                <span class="ti-plus pr-2"></span>
                                <?php echo app('translator')->get('common.add'); ?>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <div class="row">

                <div class="col-lg-3">
                    <div class="row">
                        <div class="col-lg-12">
                            <?php if(isset($editData)): ?>
                                <?php echo e(Form::open(['class' => 'form-horizontal', 'files' => true, 'route' => ['suppliers-update', $editData->id], 'method' => 'PUT', 'enctype' => 'multipart/form-data'])); ?>

                            <?php else: ?>
                                <?php if(userPermission('suppliers-store')): ?>
                                    <?php echo e(Form::open([
                                        'class' => 'form-horizontal',
                                        'files' => true,
                                        'route' => 'suppliers-store',
                                        'method' => 'POST',
                                        'enctype' => 'multipart/form-data',
                                    ])); ?>

                                <?php endif; ?>
                            <?php endif; ?>
                            <div class="white-box">
                                <div class="main-title">
                                    <h3 class="mb-15">
                                        <?php if(isset($editData)): ?>
                                            <?php echo app('translator')->get('inventory.edit_supplier'); ?>
                                        <?php else: ?>
                                            <?php echo app('translator')->get('inventory.add_supplier'); ?>
                                        <?php endif; ?>
                                    </h3>
                                </div>
                                <div class="add-visitor">
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <div class="primary_input">
                                                <label> <?php echo app('translator')->get('inventory.company_name'); ?> <span class="text-danger"> *</span> </label>
                                                <input class="primary_input_field"
                                                    type="text" name="company_name" autocomplete="off"
                                                    value="<?php echo e(isset($editData) ? $editData->company_name : old('company_name')); ?>">


                                                <?php if($errors->has('company_name')): ?>
                                                    <span class="text-danger">
                                                        <?php echo e($errors->first('company_name')); ?>

                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="col-lg-12 mt-15">
                                            <div class="primary_input">
                                                <label> <?php echo app('translator')->get('inventory.company_address'); ?> <span class="text-danger"> *</span> </label>
                                                <textarea class="primary_input_field" cols="0" rows="4" name="company_address" id="company_address"><?php echo e(isset($editData) ? $editData->company_address : old('company_address')); ?></textarea>


                                                <?php if($errors->has('company_address')): ?>
                                                    <span class="text-danger custom-server-feedback" role="alert">
                                                        <?php echo e($errors->first('company_address')); ?>

                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="col-lg-12 mt-15">
                                            <div class="primary_input">
                                                <label class="primary_input_label" for=""><?php echo app('translator')->get('inventory.contact_person_name'); ?> <span
                                                        class="text-danger"> *</span></label>
                                                <input class="primary_input_field"
                                                    type="text" name="contact_person_name" autocomplete="off"
                                                    value="<?php echo e(isset($editData) ? $editData->contact_person_name : old('contact_person_name')); ?>">


                                                <?php if($errors->has('contact_person_name')): ?>
                                                    <span class="text-danger">
                                                        <?php echo e($errors->first('contact_person_name')); ?>

                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="col-lg-12 mt-15">
                                            <div class="primary_input">
                                                <label class="primary_input_label" for=""><?php echo app('translator')->get('inventory.contact_person_mobile'); ?> <span
                                                        class="text-danger"> *</span></label>
                                                <input
                                                    class="primary_input_field form-control<?php echo e($errors->has('contact_person_mobile') ? ' is-invalid' : ''); ?>"
                                                    type="tel" oninput="phoneCheck(this)" name="contact_person_mobile"
                                                    autocomplete="off"
                                                    value="<?php echo e(isset($editData) ? $editData->contact_person_mobile : old('contact_person_mobile')); ?>">


                                                <?php if($errors->has('contact_person_mobile')): ?>
                                                    <span class="text-danger">
                                                        <?php echo e($errors->first('contact_person_mobile')); ?>

                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="col-lg-12 mt-15">
                                            <div class="primary_input">
                                                <label class="primary_input_label" for=""><?php echo app('translator')->get('inventory.contact_person_email'); ?> <span
                                                        class="text-danger"> *</span></label>
                                                <input oninput="emailCheck(this)"
                                                    class="primary_input_field form-control<?php echo e($errors->has('contact_person_email') ? ' is-invalid' : ''); ?>"
                                                    type="email" name="contact_person_email" autocomplete="off"
                                                    value="<?php echo e(isset($editData) ? $editData->contact_person_email : old('contact_person_email')); ?>">
                                                <?php if($errors->has('contact_person_email')): ?>
                                                    <span class="text-danger">
                                                        <?php echo e($errors->first('contact_person_email')); ?>

                                                    </span>
                                                <?php endif; ?>

                                            </div>
                                        </div>

                                        <div class="col-lg-12 mt-15">
                                            <div class="primary_input">
                                                <label class="primary_input_label" for=""><?php echo app('translator')->get('common.description'); ?>
                                                    <span></span> </label>
                                                <textarea class="primary_input_field form-control" cols="0" rows="4" name="description" id="description"><?php echo e(isset($editData) ? $editData->description : old('description')); ?></textarea>


                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                        $tooltip = '';
                                        if (userPermission('suppliers-store') || userPermission('suppliers-edit')) {
                                            $tooltip = '';
                                        } else {
                                            $tooltip = 'You have no permission to add';
                                        }
                                    ?>
                                    <div class="row mt-40">
                                        <div class="col-lg-12 text-center">
                                            <button class="primary-btn fix-gr-bg submit" data-toggle="tooltip"
                                                title="<?php echo e($tooltip); ?>">
                                                <span class="ti-check"></span>
                                                <?php if(isset($editData)): ?>
                                                    <?php echo app('translator')->get('common.update'); ?>
                                                <?php else: ?>
                                                    <?php echo app('translator')->get('common.save'); ?>
                                                <?php endif; ?>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php echo e(Form::close()); ?>

                        </div>
                    </div>
                </div>

                <div class="col-lg-9">

                    <div class="white-box">
                        <div class="row">
                            <div class="col-lg-4 no-gutters">
                                <div class="main-title">
                                    <h3 class="mb-15"> <?php echo app('translator')->get('inventory.supplier_list'); ?></h3>
                                </div>
                            </div>
                        </div>
    
                        <div class="row">
    
                            <div class="col-lg-12">
                                <?php if (isset($component)) { $__componentOriginal163c8ba6efb795223894d5ffef5034f5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal163c8ba6efb795223894d5ffef5034f5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
                                    <table id="table_id" class="table" cellspacing="0" width="100%">
                                        <thead>
    
                                            <tr>
                                                <th> <?php echo app('translator')->get('inventory.supplier_name'); ?></th>
                                                <th> <?php echo app('translator')->get('inventory.company_name'); ?></th>
                                                <th> <?php echo app('translator')->get('inventory.company_address'); ?></th>
                                                <th> <?php echo app('translator')->get('common.email'); ?></th>
                                                <th> <?php echo app('translator')->get('common.mobile'); ?></th>
                                                <th> <?php echo app('translator')->get('common.action'); ?></th>
                                            </tr>
                                        </thead>
    
                                        <tbody>
                                            <?php if(isset($suppliers)): ?>
                                                <?php $__currentLoopData = $suppliers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                    <tr>
    
                                                        <td><?php echo e($value->contact_person_name); ?></td>
                                                        <td><?php echo e($value->company_name); ?></td>
                                                        <td><?php echo e($value->company_address); ?></td>
                                                        <td><?php echo e($value->contact_person_email); ?></td>
                                                        <td><?php echo e($value->contact_person_mobile); ?></td>
                                                        <td>
                                                            <?php if (isset($component)) { $__componentOriginal5828d9175fa53510a68ffc290f67c972 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5828d9175fa53510a68ffc290f67c972 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.drop-down','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('drop-down'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
                                                                <?php if(userPermission('suppliers-edit')): ?>
                                                                    <a class="dropdown-item"
                                                                        href="<?php echo e(route('suppliers-edit', $value->id)); ?>">
                                                                        <?php echo app('translator')->get('common.edit'); ?></a>
                                                                <?php endif; ?>
                                                                <?php if(userPermission('suppliers-delete')): ?>
                                                                    <a class="deleteUrl dropdown-item"
                                                                        data-modal-size="modal-md" title="<?php echo app('translator')->get('inventory.delete_supplier'); ?>"
                                                                        href="<?php echo e(route('delete-supplier-view', $value->id)); ?>">
                                                                        <?php echo app('translator')->get('common.delete'); ?></a>
                                                                <?php endif; ?>
                                                             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5828d9175fa53510a68ffc290f67c972)): ?>
<?php $attributes = $__attributesOriginal5828d9175fa53510a68ffc290f67c972; ?>
<?php unset($__attributesOriginal5828d9175fa53510a68ffc290f67c972); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5828d9175fa53510a68ffc290f67c972)): ?>
<?php $component = $__componentOriginal5828d9175fa53510a68ffc290f67c972; ?>
<?php unset($__componentOriginal5828d9175fa53510a68ffc290f67c972); ?>
<?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $attributes = $__attributesOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $component = $__componentOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__componentOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('backEnd.partials.data_table_js', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

<?php echo $__env->make('backEnd.master', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/mmcityue/public_html/resources/views/backEnd/inventory/supplierList.blade.php ENDPATH**/ ?>