<?php

$defaultBrand = function_exists('cityBrand')
    ? cityBrand('name', 'Mechara-Micheta City Education Office')
    : 'Mechara-Micheta City Education Office';

return [
    'id' => 'login-content',
    'name' => __('edulia.login_content'),
    'icon' => '<i class="icon-lock"></i>',
    'tab' => 'Login',
    'fields' => [
        [
            'id' => 'login_brand_name',
            'type' => 'text',
            'value' => $defaultBrand,
            'class' => '',
            'label_title' => __('edulia.login_brand_name'),
            'placeholder' => __('edulia.enter_text'),
        ],
        [
            'id' => 'login_page_title',
            'type' => 'text',
            'value' => 'Login',
            'class' => '',
            'label_title' => __('edulia.login_page_title'),
            'placeholder' => __('edulia.enter_text'),
        ],
        [
            'id' => 'login_subtitle',
            'type' => 'text',
            'value' => '',
            'class' => '',
            'label_title' => __('edulia.login_subtitle'),
            'placeholder' => __('edulia.enter_text'),
        ],
        [
            'id' => 'login_logo',
            'type' => 'file',
            'field_desc' => __('only .jpg,.png allowed and max size is 3MB'),
            'max_size' => 3,
            'ext' => ['jpg', 'png'],
            'label_title' => __('edulia.login_logo'),
        ],
        [
            'id' => 'login_email_placeholder',
            'type' => 'text',
            'value' => 'Enter Username or Email Address',
            'class' => '',
            'label_title' => __('edulia.login_email_placeholder'),
            'placeholder' => __('edulia.enter_placeholder'),
        ],
        [
            'id' => 'login_password_placeholder',
            'type' => 'text',
            'value' => 'Enter Password',
            'class' => '',
            'label_title' => __('edulia.login_password_placeholder'),
            'placeholder' => __('edulia.enter_placeholder'),
        ],
        [
            'id' => 'login_remember_label',
            'type' => 'text',
            'value' => 'Remember Me',
            'class' => '',
            'label_title' => __('edulia.login_remember_label'),
            'placeholder' => __('edulia.enter_text'),
        ],
        [
            'id' => 'login_forgot_label',
            'type' => 'text',
            'value' => 'Forgot Password?',
            'class' => '',
            'label_title' => __('edulia.login_forgot_label'),
            'placeholder' => __('edulia.enter_text'),
        ],
        [
            'id' => 'login_button_text',
            'type' => 'text',
            'value' => 'Sign In',
            'class' => '',
            'label_title' => __('edulia.login_button_text'),
            'placeholder' => __('edulia.enter_text'),
        ],
        [
            'id' => 'login_home_link_label',
            'type' => 'text',
            'value' => 'Back to website',
            'class' => '',
            'label_title' => __('edulia.login_home_link_label'),
            'placeholder' => __('edulia.enter_text'),
        ],
    ],
];
