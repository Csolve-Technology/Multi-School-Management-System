<?php

return [
    'id' => 'footer-copyright',
    'name' => __('edulia.copyright_area'),
    'icon' => '<i class="icon-clipboard"></i>',
    'tab' => "Footer",
    'fields' => [
        [
            'id'            => 'footer-copy-right-text',
            'type'          => 'text',
            'value'         => '',
            'class'         => '',
            'label_title'   => __('edulia.footer_copy_right_text'),
            'label_desc'    => '',
            'field_desc'    => __('Leave blank to auto-generate from the Header Content brand name.'),
            'placeholder'   => __('edulia.enter_text'),
        ],
        [
            'id'            => 'footer_powered_by_label',
            'type'          => 'text',
            'value'         => 'Powered by',
            'class'         => '',
            'label_title'   => __('Powered by label'),
            'placeholder'   => __('Powered by'),
            'field_desc'    => __('Shown before the technology credit. Leave blank to use “Powered by”.'),
        ],
        [
            'id'            => 'footer_powered_by_name',
            'type'          => 'text',
            'value'         => 'Csolve Technology',
            'class'         => '',
            'label_title'   => __('Powered by name'),
            'placeholder'   => __('Csolve Technology'),
            'field_desc'    => __('Leave blank to use Csolve Technology.'),
        ],
        [
            'id'            => 'footer_powered_by_url',
            'type'          => 'text',
            'value'         => 'https://csolvetechnology.com/',
            'class'         => '',
            'label_title'   => __('Powered by URL'),
            'placeholder'   => __('https://csolvetechnology.com/'),
            'field_desc'    => __('Leave blank to link to https://csolvetechnology.com/.'),
        ],
        [
            'id'                => 'footer-social-icons',
            'type'              => 'repeater',
            'label_title'       => __('edulia.social_icons'),
            'repeater_title'    => __('edulia.icon'),
            'multi'             => true,
            'fields'            =>
                [
                    [
                        'id'            => 'footer-social-icon-class',
                        'type'          => 'text',
                        'value'         => 'fab fa-twitter',
                        'class'         => '',
                        'label_title'   => __('edulia.icon_class'),
                        'placeholder'   => __('edulia.enter_icon_class'),
                    ],
                    [
                        'id'            => 'footer-social-label',
                        'type'          => 'text',
                        'class'         => '',
                        'value'         => '',
                        'label_title'   => __('edulia.left_menu_label'),
                        'placeholder'   => __('edulia.enter_label'),
                    ],
                    [
                        'id'            => 'footer-social-icon-url',
                        'type'          => 'text',
                        'class'         => '',
                        'value'         => 'https://twitter.com/',
                        'label_title'   => __('edulia.url'),
                        'placeholder'   => __('edulia.enter_url'),
                    ],
                ],
        ],
    ]
];
