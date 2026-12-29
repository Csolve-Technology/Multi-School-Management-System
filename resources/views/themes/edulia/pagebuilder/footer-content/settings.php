<?php

return [
    'id' => 'footer-content',
    'name' => __('edulia.content_area'),
    'icon' => '<i class="icon-clipboard"></i>',
    'tab' => "Footer",
    'fields' => [
        [
            'id'            => 'footer_brand_name',
            'type'          => 'text',
            'value'         => '',
            'class'         => '',
            'label_title'   => __('edulia.footer_brand_name'),
            'placeholder'   => __('Leave blank to use Header Content brand name'),
            'field_desc'    => __('Uses Header Content brand when empty so header and footer stay in sync.'),
        ],
        [
            'id'            => 'footer_menu_image',
            'type'          => 'file',
            'field_desc' => __('edulia.only_allowed_and_max_size_is_3MB') . ' ' . __('Leave empty to reuse the Header Content logo.'),
            'max_size' => 3, // size in MB
            'ext' => ['jpg', 'png', 'jpeg', 'webp'],
            'label_title'   => __('edulia.footer_menu_upload_image')
        ],
        [
            'id'            => 'footer-right-content-text',
            'type'          => 'textarea',
            'value'         => '',
            'class'         => '',
            'label_title'   => __('Footer content'),
            'placeholder'   => __('edulia.enter_text'),
            'field_desc'    => __('This text appears under the footer logo and brand name.'),
        ],
        [
            'id'            => 'footer-content-bg-color',
            'type'          => 'colorpicker',
            'value'         => 'rgb(0,0,0)',
            'class'         => '',
            'label_title'   => __('Color picker field'),
            'label_desc'    => __('This is the label description you can use here'),
            'field_desc'    => __('This is the field description text you can use here'),
            'placeholder'   => __('Add color code or select'),
        ],
    ]
];
