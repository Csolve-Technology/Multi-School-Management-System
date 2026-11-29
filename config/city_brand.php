<?php

/*
|--------------------------------------------------------------------------
| City public-site brand theme
|--------------------------------------------------------------------------
|
| Change these values (or the matching CITY_BRAND_* / CITY_COLOR_* env keys)
| when deploying for a new city. Layout/UI stays the same — only branding
| colors (and optional name/tagline) need updating.
|
| Primary cascade used across the public site:
|   primary   → buttons, links, accents          (--aio-blue)
|   secondary → headings, strong brand surfaces  (--aio-navy)
|   accent    → supporting brand / gradients     (--aio-teal)
|   highlight → emphasis underlines / stars      (--aio-gold)
|
*/

return [

    'name' => env('CITY_BRAND_NAME', 'Mechara-Micheta City Education Office'),

    'tagline' => env('CITY_BRAND_TAGLINE', 'All In One School Management System'),

    'colors' => [

        // Core brand palette — edit these for a new city
        'primary' => env('CITY_COLOR_PRIMARY', '#2865af'),
        'secondary' => env('CITY_COLOR_SECONDARY', '#193b88'),
        'secondary_deep' => env('CITY_COLOR_SECONDARY_DEEP', '#132e6b'),
        'accent' => env('CITY_COLOR_ACCENT', '#0e6b5c'),
        'highlight' => env('CITY_COLOR_HIGHLIGHT', '#fbb61b'),

        // Soft / neutral surfaces (usually fine to keep)
        'primary_soft' => env('CITY_COLOR_PRIMARY_SOFT', '#e8f0fa'),
        'accent_soft' => env('CITY_COLOR_ACCENT_SOFT', '#e6f3f0'),
        'highlight_soft' => env('CITY_COLOR_HIGHLIGHT_SOFT', '#fff6dd'),
        'ink' => env('CITY_COLOR_INK', '#14233f'),
        'muted' => env('CITY_COLOR_MUTED', '#5b6b7c'),
        'line' => env('CITY_COLOR_LINE', '#d5e0ef'),
        'surface' => env('CITY_COLOR_SURFACE', '#f3f7fc'),
        'white' => env('CITY_COLOR_WHITE', '#ffffff'),
    ],

];
