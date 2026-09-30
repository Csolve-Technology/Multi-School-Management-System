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
    <?php if(userPermission('event-edit')): ?>
        <a class="dropdown-item" href="<?php echo e(route('event-edit',$event->id)); ?>"><?php echo app('translator')->get('common.edit'); ?></a>
    <?php endif; ?>
    <?php if(userPermission('delete-event-view') ): ?>
        <a class="deleteUrl dropdown-item" data-modal-size="modal-md" title="<?php echo e(__('communicate.delete_event')); ?>" href="<?php echo e(route('delete-event-view',$event->id)); ?>"><?php echo app('translator')->get('common.delete'); ?></a>
    <?php endif; ?>
    <?php if($event->uplad_image_file != ""): ?>
        <a class="dropdown-item" href="<?php echo e(url($event->uplad_image_file)); ?>" download>
            <?php echo app('translator')->get('communicate.download'); ?> 
            <span class="pl ti-download"></span>
        </a>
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
<?php endif; ?><?php /**PATH /home/mmcityue/public_html/resources/views/backEnd/events/_eventAction.blade.php ENDPATH**/ ?>