<?php

return [

    /*
    |--------------------------------------------------------------------------
    | City Education Office platform
    |--------------------------------------------------------------------------
    |
    | school_id = 1 is the platform / city tenant. Real schools are school_id >= 2.
    | City officers authenticate against school_id=1 and are scoped by organization.
    |
    */

    'platform_school_id' => (int) env('CITY_PLATFORM_SCHOOL_ID', 1),

    'city_role_name' => 'City Education Officer',

    /*
    |--------------------------------------------------------------------------
    | Subdomain tenancy
    |--------------------------------------------------------------------------
    |
    | Resolve the tenant from the host name (schoola.city.gov.et) using the
    | existing SaasSchool() resolver, without requiring the Saas module.
    | Needs a wildcard DNS record and a wildcard vhost/SSL certificate, and
    | APP_URL must be the bare platform domain (no subdomain, no trailing slash).
    |
    */

    'subdomain_routing' => (bool) env('CITY_SUBDOMAIN_ROUTING', false),

    /*
    | Public website on a shared host (no subdomain). City Office has no frontend
    | pages, so guests hitting / or /home should see this school's site instead.
    | 0 = auto (first non-platform school that has page-builder pages).
    */
    'public_website_school_id' => (int) env('CITY_PUBLIC_SCHOOL_ID', 0),

    /*
    | Break-glass: max minutes a city officer may stay elevated in a school.
    */
    'break_glass_ttl_minutes' => (int) env('CITY_BREAK_GLASS_TTL', 60),

    /*
    | Dashboard cache TTL (seconds). Invalidated after nightly aggregation.
    */
    'dashboard_cache_ttl' => (int) env('CITY_DASHBOARD_CACHE_TTL', 300),

    /*
    | When Saas is installed, disable commercial subscription gating for city use.
    */
    'disable_subscription_gating' => (bool) env('CITY_DISABLE_SUBSCRIPTION', true),

    /*
    |--------------------------------------------------------------------------
    | Onboarding defaults
    |--------------------------------------------------------------------------
    |
    | Rows in these tables are copied from the template school to a new tenant
    | so it boots with working settings, grading and a front page. Academic data
    | (classes, sections, subjects, students) is deliberately excluded: each
    | school creates its own. Tables without a school_id column are skipped.
    |
    */

    'onboarding_clone_tables' => [
        'sm_styles',
        'sm_languages',
        'sms_templates',
        'sm_email_settings',
        'sm_notification_settings',
        'sm_background_settings',
        'sm_weekends',
        'sm_marks_grades',
        'sm_designations',
        'sm_human_departments',
        'sm_student_categories',
        'sm_frontend_persmissions',
        'sm_header_menu_managers',
        'sm_social_media_icons',
        'sm_custom_links',
        'sm_student_registration_fields',
        'sm_staff_registration_fields',
        'sm_custom_fields',
        'sm_base_setups',
    ],

];
