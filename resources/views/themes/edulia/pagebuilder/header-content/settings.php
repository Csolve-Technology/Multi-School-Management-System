<?php

$generalSetting = generalSetting();

$is_registration_permission = false;
if (moduleStatusCheck('ParentRegistration')) {
    $reg_setting                = Modules\ParentRegistration\Entities\SmRegistrationSetting::where('school_id', $generalSetting->school_id)->first();
    $is_registration_position   = $reg_setting ? $reg_setting->position : null;
    $is_registration_permission = $reg_setting ? $reg_setting->registration_permission == 1 : false;
}

$defaultBrand = function_exists('cityBrand')
    ? cityBrand('name', 'Mechara-Micheta City Education Office')
    : 'Mechara-Micheta City Education Office';

$fields = [
    [
        'id' => 'info_header_brand',
        'type' => 'info',
        'label_title' => __('edulia.header_brand_section'),
        'label_desc' => __('edulia.header_brand_section_desc'),
    ],
    [
        'id' => 'header_brand_name',
        'type' => 'text',
        'value' => $defaultBrand,
        'class' => '',
        'label_title' => __('edulia.header_brand_name'),
        'placeholder' => __('edulia.enter_text'),
    ],
    [
        'id' => 'header_tagline',
        'type' => 'text',
        'value' => 'All In One School Management System',
        'class' => '',
        'label_title' => __('edulia.header_tagline'),
        'placeholder' => __('edulia.enter_text'),
    ],
    [
        'id' => 'header_brand_short',
        'type' => 'text',
        'value' => 'Mechara-Micheta',
        'class' => '',
        'label_title' => __('edulia.header_brand_short'),
        'placeholder' => __('edulia.enter_text'),
    ],
    [
        'id' => 'header_brand_subtitle',
        'type' => 'text',
        'value' => 'Education Office',
        'class' => '',
        'label_title' => __('edulia.header_brand_subtitle'),
        'placeholder' => __('edulia.enter_text'),
    ],
    [
        'id' => 'header_menu_image',
        'type' => 'file',
        'field_desc' => __('only .jpg,.png allowed and max size is 3MB'),
        'max_size' => 3,
        'ext' => ['jpg', 'png'],
        'label_title' => __('edulia.upload_logo'),
    ],
    [
        'id' => 'info_header_contact',
        'type' => 'info',
        'label_title' => __('edulia.header_contact_section'),
        'label_desc' => __('edulia.header_contact_section_desc'),
    ],
    [
        'id' => 'header_contact_phone',
        'type' => 'text',
        'value' => '+251 934 408 928',
        'class' => '',
        'label_title' => __('edulia.header_contact_phone'),
        'placeholder' => __('+251 ...'),
    ],
    [
        'id' => 'header_contact_email',
        'type' => 'text',
        'value' => 'info@meahidalnur.com',
        'class' => '',
        'label_title' => __('edulia.header_contact_email'),
        'placeholder' => __('info@example.com'),
    ],
    [
        'id' => 'header_contact_address',
        'type' => 'text',
        'value' => '',
        'class' => '',
        'label_title' => __('edulia.header_contact_address'),
        'placeholder' => __('edulia.enter_text'),
    ],
    [
        'id' => 'header_top_menu',
        'type' => 'select',
        'class' => '',
        'label_title' => __('edulia.topbar_display'),
        'label_desc' => '',
        'options' => [
            1 => 'Show',
            0 => 'Hide',
        ],
        'default' => 1,
        'value' => 1,
    ],
    [
        'id' => 'header-left-menus',
        'type' => 'repeater',
        'label_title' => __('edulia.topbar_left_content'),
        'repeater_title' => __('edulia.content'),
        'multi' => true,
        'fields' => [
            [
                'id' => 'header-left-menu-icon-class',
                'type' => 'text',
                'value' => 'fa fa-phone-alt',
                'class' => 'icon_picker',
                'label_title' => __('edulia.topbar_icon_class'),
                'placeholder' => __('edulia.enter_icon_class'),
            ],
            [
                'id' => 'header-left-menu-label',
                'type' => 'text',
                'class' => '',
                'value' => '+251 934 408 928',
                'label_title' => __('edulia.topbar_label'),
                'placeholder' => __('edulia.enter_label'),
            ],
            [
                'id' => 'header-left-menu-icon-url',
                'type' => 'text',
                'class' => '',
                'value' => 'tel:+251934408928',
                'label_title' => __('edulia.topbar_url'),
                'placeholder' => __('edulia.enter_url'),
            ],
        ],
    ],
    [
        'id' => 'header-right-menus',
        'type' => 'repeater',
        'label_title' => __('edulia.right_topbar_content'),
        'repeater_title' => __('edulia.content'),
        'multi' => true,
        'fields' => [
            [
                'id' => 'header-right-icon-class',
                'type' => 'text',
                'value' => 'fab fa-twitter',
                'class' => 'icon_picker',
                'label_title' => __('edulia.enter_icon_class'),
                'placeholder' => __('edulia.enter_icon_class'),
            ],
            [
                'id' => 'header-right-menu-label',
                'type' => 'text',
                'class' => '',
                'value' => '',
                'label_title' => __('edulia.topbar_label'),
                'placeholder' => __('edulia.enter_label'),
            ],
            [
                'id' => 'header-right-icon-url',
                'type' => 'text',
                'class' => '',
                'value' => 'https://twitter.com/',
                'label_title' => __('edulia.topbar_url'),
                'placeholder' => __('edulia.enter_url'),
            ],
        ],
    ],
    [
        'id' => 'header_menu_search',
        'type' => 'select',
        'class' => '',
        'label_title' => __('edulia.menu_search_display'),
        'label_desc' => '',
        'options' => [
            1 => 'Show',
            0 => 'Hide',
        ],
        'default' => 1,
        'value' => 1,
    ],
    [
        'id' => 'header_menu_search_placeholder',
        'type' => 'text',
        'value' => 'Search...',
        'class' => '',
        'label_title' => __('edulia.menu_search_placeholder'),
        'placeholder' => __('edulia.enter_placeholder'),
    ],
];

if (moduleStatusCheck('ParentRegistration') && $is_registration_permission == 1) {
    
    $fields[] =  [
            'id'            => 'info_seprator_parent_id',
            'type'          => 'info',
            'label_title'   => __('edulia.parent_registration'),
            'label_desc'    => __('edulia.this_parent_registration_module'), 
    ];

    $fields[] =  [
        'id' => 'header-parent-registration-is-show-menu',
        'type' => 'select',
        'class' => '',
        'label_title' => __('edulia.is_show_parent_registration'),
        'label_desc' => '',
        'options' => [
            1 => 'Show',
            0 => 'Hide',
        ],
        'default' => 1,
        'value' => 1,
    ];

    $fields[] =  [
            'id'            => 'header-right-parent-registration-menu-icon-class',
            'type'          => 'text',
            'value'         => 'fas fa-book',
            'class'         => 'icon_picker',
            'label_title'   => __('edulia.parent_registration_icon_class'),
            'placeholder'   => __('edulia.enter_icon_class'),
        ];
    
    $fields[] =  [
            'id'            => 'header-parent-registration-menu-label',
            'type'          => 'text',
            'class'         => '',
            'value'         => __('edulia.parent_registration'),
            'label_title'   => __('edulia.parent_registration_label'),
            'placeholder'   => __('edulia.enter_label'),
        ];

    $fields[] =   [
            'id' => 'header-parent-registration-redirect-menu',
            'type' => 'select',
            'class' => '',
            'label_title' => __('edulia.menu_redirect_to'),
            'label_desc' => '',
            'options' => [
                1 => 'Same Tab',
                0 => 'New Tab',
            ],
            'default' => 1,
            'value' => 1,
        ];
}

if (moduleStatusCheck('Saas') && session('domain') == 'school') {
    $fields[] =  [
            'id'            => 'info_seprator_school_id',
            'type'          => 'info',
            'label_title'   => __('edulia.school_registration'),
            'label_desc'    => __('edulia.this_school_registration_module'), 
        ];

    $fields[] =  [
            'id' => 'header-school-is-show-menu',
            'type' => 'select',
            'class' => '',
            'label_title' => __('edulia.is_show_school_registration'),
            'label_desc' => '',
            'options' => [
                1 => 'Show',
                0 => 'Hide',
            ],
            'default' => 1,
            'value' => 1,
    ];
    
    $fields[] =  [
                'id'            => 'header-school-menu-icon-class',
                'type'          => 'text',
                'value'         => 'fas fa-school',
                'class'         => 'icon_picker',
                'label_title'   => __('edulia.topbar_icon_class'),
                'placeholder'   => __('edulia.enter_icon_class'),
        ];

    $fields[] =  [
                'id'            => 'header-school-menu-label',
                'type'          => 'text',
                'class'         => '',
                'value'         => __('edulia.school_registration'),
                'label_title'   => __('edulia.topbar_label'),
                'placeholder'   => __('edulia.enter_label'),
        ];

    $fields[] =  [
                'id' => 'header-school-redirect-menu',
                'type' => 'select',
                'class' => '',
                'label_title' => __('edulia.menu_redirect_to'),
                'label_desc' => '',
                'options' => [
                    1 => 'Same Tab',
                    0 => 'New Tab',
                ],
                'default' => 1,
                'value' => 1,
            ];
        
}

return [
    'id' => 'header-content',
    'name' => __('edulia.header_content'),
    'icon' => '<i class="icon-clipboard"></i>',
    'tab' => "Header",
    'fields' => $fields,
];
