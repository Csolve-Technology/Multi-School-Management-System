<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Advanced ID Card Designer
    |--------------------------------------------------------------------------
    | Schools listed here are eligible for the advanced designer by default.
    | Runtime enablement still requires sm_general_settings.enable_advanced_id_card = 1
    | so other schools never inherit Mechara's layout automatically.
    */
    'advanced_default_school_names' => [
        'Mechara Secondary School',
    ],

    'advanced_default_domains' => [
        'mechara',
    ],

    'card_defaults' => [
        'width_mm' => 86,
        'height_mm' => 54,
    ],
];
