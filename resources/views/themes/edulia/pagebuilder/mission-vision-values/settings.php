<?php

return [
    'id' => 'mission-vision-values',
    'name' => __('Mission, Vision & Values'),
    'icon' => '<i class="icon-clipboard"></i>',
    'tab' => 'General',
    'fields' => [
        [
            'id' => 'mvv_eyebrow',
            'type' => 'text',
            'value' => 'Our Identity',
            'label_title' => __('Section eyebrow'),
            'placeholder' => __('Our Identity'),
        ],
        [
            'id' => 'mvv_heading',
            'type' => 'text',
            'value' => 'Vision, Mission & Core Values',
            'label_title' => __('Section heading'),
            'placeholder' => __('Vision, Mission & Core Values'),
        ],
        [
            'id' => 'mvv_intro',
            'type' => 'textarea',
            'value' => 'Guiding principles that shape how the City Education Office serves schools, families, and the community.',
            'label_title' => __('Intro text'),
        ],
        [
            'id' => 'mvv_vision_title',
            'type' => 'text',
            'value' => 'Vision',
            'label_title' => __('Vision title'),
        ],
        [
            'id' => 'mvv_vision_text',
            'type' => 'editor',
            'value' => 'A city where every school delivers quality learning, every student thrives, and education decisions are guided by timely, reliable data.',
            'label_title' => __('Vision text'),
        ],
        [
            'id' => 'mvv_mission_title',
            'type' => 'text',
            'value' => 'Mission',
            'label_title' => __('Mission title'),
        ],
        [
            'id' => 'mvv_mission_text',
            'type' => 'editor',
            'value' => 'To lead, support, and monitor schools across Mechara-Mechata through accountable administration, teacher development, community partnership, and evidence-based planning.',
            'label_title' => __('Mission text'),
        ],
        [
            'id' => 'mvv_values_title',
            'type' => 'text',
            'value' => 'Core Values',
            'label_title' => __('Core values title'),
        ],
        [
            'id' => 'mvv_values',
            'type' => 'repeater',
            'label_title' => __('Core values'),
            'repeater_title' => __('Value'),
            'multi' => true,
            'fields' => [
                [
                    'id' => 'value_icon',
                    'type' => 'text',
                    'value' => 'fas fa-check',
                    'label_title' => __('Icon class (Font Awesome)'),
                    'placeholder' => __('fas fa-check'),
                ],
                [
                    'id' => 'value_title',
                    'type' => 'text',
                    'value' => 'Accountability',
                    'label_title' => __('Title'),
                ],
                [
                    'id' => 'value_text',
                    'type' => 'textarea',
                    'value' => 'We take responsibility for school outcomes and public trust.',
                    'label_title' => __('Description'),
                ],
            ],
        ],
    ],
];
