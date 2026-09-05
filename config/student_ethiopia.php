<?php

return [
    'admission_types' => [
        'host_local' => 'Host/Local',
        'refugee' => 'Refugee',
        'returnee' => 'Returnee',
        'foreign' => 'Foreign',
    ],

    'disability_options' => [
        'no' => 'No',
        'yes' => 'Yes',
    ],

    'economic_status' => [
        '1' => '1 — Wealthiest',
        '2' => '2',
        '3' => '3',
        '4' => '4',
        '5' => '5 — Poorest',
    ],

    'parent_status' => [
        'both_alive' => 'Both Parents Alive',
        'mother_alive' => 'Mother Alive',
        'father_alive' => 'Father Alive',
        'none_alive' => 'No Parents Alive',
    ],

    'education_levels' => [
        'illiterate' => 'Illiterate',
        'primary' => 'Primary Education',
        'middle_school' => 'Middle School Education',
        'secondary' => 'Secondary Education',
        'certificate' => 'Certificate',
        'diploma' => 'Diploma',
        'bachelors' => "Bachelor's Degree",
        'masters' => "Master's Degree",
        'doctoral' => 'Doctoral Degree',
        'postdoctoral' => 'Postdoctoral Research',
        'other' => 'Other',
    ],

    'family_head_gender' => [
        'male' => 'Male',
        'female' => 'Female',
    ],

    /**
     * Registration field keys added for Ethiopian city reporting.
     * Used by migrations / tenant provisioner to seed sm_student_registration_fields.
     */
    'registration_fields' => [
        'admission_type',
        'middle_name',
        'disability',
        'disability_description',
        'country_of_birth',
        'region_of_birth',
        'zone_of_birth',
        'woreda_of_birth',
        'nationality',
        'region',
        'zone',
        'woreda',
        'kebele',
        'area',
        'student_economic_status',
        'parent_status',
        'fathers_education_level',
        'mothers_education_level',
        'family_head_gender',
    ],
];
