<?php if (! $__env->hasRenderedOnce('638ce9d1-2676-4611-b362-5256a90eec76')): $__env->markAsRenderedOnce('638ce9d1-2676-4611-b362-5256a90eec76');
$__env->startPush(config('pagebuilder.site_style_var')); ?>
    <style>
        iframe {
            width: 100% !important;
            height: 100% !important;
        }
        .google_map{
            height: 200px;
        }
    </style>
<?php $__env->stopPush(); endif; ?>
<div class="contacts_info mt-5">
    <p><?php echo pagesetting('google_map_editor'); ?></p>
    <div class="google_map w-100">
        <?php echo pagesetting('google_map_key'); ?>

    </div>
</div>
<?php /**PATH /home/mmcityue/public_html/resources/views/themes/edulia/pagebuilder/google-map/view.blade.php ENDPATH**/ ?>