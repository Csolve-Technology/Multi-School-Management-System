<?php

return [
    'id' => 'sms-benefits',
    'name' => __('SMS Benefits'),
    'icon' => '<i class="icon-clipboard"></i>',
    'tab' => 'General',
    'fields' => [
        [
            'id' => 'sms_benefits_mode',
            'type' => 'select',
            'label_title' => __('Display mode'),
            'options' => [
                'full' => __('Full grid (About page)'),
                'home' => __('Homepage split (content + image)'),
            ],
            'default' => 'full',
            'value' => 'full',
        ],
        [
            'id' => 'sms_benefits_eyebrow',
            'type' => 'text',
            'value' => 'All-in-One SMS',
            'label_title' => __('Eyebrow'),
        ],
        [
            'id' => 'sms_benefits_heading',
            'type' => 'text',
            'value' => 'Benefits of the All-in-One School Management System',
            'label_title' => __('Heading'),
        ],
        [
            'id' => 'sms_benefits_intro',
            'type' => 'textarea',
            'value' => 'A unified digital platform that strengthens school administration, city-wide monitoring, communication, and evidence-based decision-making.',
            'label_title' => __('Intro text'),
        ],
        [
            'id' => 'sms_benefits_image',
            'type' => 'file',
            'field_desc' => __('Recommended: landscape or portrait image, max 3MB'),
            'max_size' => 3,
            'ext' => ['jpg', 'jpeg', 'png', 'webp'],
            'label_title' => __('Right-side image (homepage mode)'),
        ],
        [
            'id' => 'sms_benefits_items',
            'type' => 'repeater',
            'label_title' => __('Benefit items'),
            'repeater_title' => __('Benefit'),
            'multi' => true,
            'fields' => [
                [
                    'id' => 'benefit_icon',
                    'type' => 'text',
                    'value' => 'fas fa-chart-line',
                    'label_title' => __('Icon class'),
                    'placeholder' => __('fas fa-chart-line'),
                ],
                [
                    'id' => 'benefit_title',
                    'type' => 'text',
                    'value' => 'Better Administration',
                    'label_title' => __('Title'),
                ],
                [
                    'id' => 'benefit_text',
                    'type' => 'textarea',
                    'value' => 'Simplify attendance, exams, fees, staff records, and daily school operations in one secure system.',
                    'label_title' => __('Description'),
                ],
            ],
        ],
        [
            'id' => 'sms_benefits_button',
            'type' => 'text',
            'value' => 'Learn more',
            'label_title' => __('Button label'),
        ],
        [
            'id' => 'sms_benefits_button_link',
            'type' => 'text',
            'value' => '/aboutus-page',
            'label_title' => __('Button link'),
        ],
    ],
];
