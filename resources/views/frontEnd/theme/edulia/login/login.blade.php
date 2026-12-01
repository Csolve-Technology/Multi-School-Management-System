@php
    $gs = generalSetting();
    App::setLocale(getUserLanguage());
    $ttl_rtl = userRtlLtl();

    $login_background = App\SmBackgroundSetting::where([['is_default', 1], ['title', 'Login Background']])->first();

    if (empty($login_background)) {
        $css = '';
    } else {
        if (!empty($login_background->image)) {
            $css = "background-image: url('" . url($login_background->image) . "');";
        } else {
            $css = 'background:' . $login_background->color . ';';
        }
    }

    $schoolName = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_brand_name', cityBrand('name', 'Mechara-Micheta City Education Office'))
        : cityBrand('name', 'Mechara-Micheta City Education Office');
    $loginTitle = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_page_title', __('auth.login'))
        : __('auth.login');
    $loginSubtitle = function_exists('loginCmsSetting') ? loginCmsSetting('login_subtitle', '') : '';
    $loginEmailPlaceholder = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_email_placeholder', 'Enter Username or Email Address')
        : 'Enter Username or Email Address';
    $loginPasswordPlaceholder = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_password_placeholder', __('auth.enter_password'))
        : __('auth.enter_password');
    $loginRememberLabel = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_remember_label', __('auth.remember_me'))
        : __('auth.remember_me');
    $loginForgotLabel = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_forgot_label', __('auth.forget_password') . '?')
        : (__('auth.forget_password') . '?');
    $loginButtonText = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_button_text', 'Sign In')
        : 'Sign In';
    $loginHomeLabel = function_exists('loginCmsSetting')
        ? loginCmsSetting('login_home_link_label', __('Back to website'))
        : __('Back to website');
    $cmsLogo = function_exists('loginCmsLogoUrl') ? loginCmsLogoUrl() : null;
    $logoUrl = $cmsLogo ?: defaultLogo(optional($gs)->logo);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @if (isset($ttl_rtl) && $ttl_rtl == 1) dir="rtl" class="rtl" @endif>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="icon" href="{{ asset(($gs->favicon ?? null) ?: 'public/uploads/settings/favicon.png') }}" type="image/png" />
    <title>{{ $schoolName }} — {{ $loginTitle }}</title>
    <meta name="_token" content="{!! csrf_token() !!}" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/css/fontawesome.all.min.css') }}">

    @if(userRtlLtl() ==1)
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/css/style_rtl.css') }}">
    @else
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/css/style.css') }}">
    @endif

    @include('partials.city-brand-theme')
    <style>
        body {
            font-family: var(--aio-font);
            margin: 0;
        }

        .aio-login {
            align-items: center;
            background:
                radial-gradient(circle at 12% 18%, rgba(var(--aio-gold-rgb), 0.18), transparent 28%),
                radial-gradient(circle at 88% 12%, rgba(var(--aio-teal-rgb), 0.22), transparent 30%),
                var(--aio-brand-grad);
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            display: flex;
            justify-content: center;
            min-height: 100vh;
            padding: 40px 16px;
            position: relative;
        }

        .aio-login::before {
            background: linear-gradient(135deg, rgba(var(--aio-navy-rgb), 0.72) 0%, rgba(var(--aio-blue-rgb), 0.55) 55%, rgba(var(--aio-teal-rgb), 0.62) 100%);
            content: "";
            inset: 0;
            position: absolute;
        }

        .aio-login .login_wrapper {
            background: var(--aio-white);
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: var(--aio-radius);
            box-shadow: var(--aio-shadow);
            max-width: 440px;
            padding: 34px 32px 28px;
            position: relative;
            width: 100%;
            z-index: 1;
        }

        .aio-login .login_wrapper_logo {
            margin: 0 auto 6px;
            text-align: center;
        }

        .aio-login .login_wrapper_logo a {
            display: inline-block;
        }

        .aio-login .login_wrapper_logo img {
            background: #fff;
            border: 3px solid #e8f0fa;
            border-radius: 50%;
            box-shadow: 0 8px 22px rgba(25, 59, 136, 0.12);
            display: block;
            height: 72px;
            margin: 0 auto;
            object-fit: cover;
            width: 72px;
        }

        .aio-login .aio-login__brand {
            color: var(--aio-navy);
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            margin: 0 0 14px;
            text-align: center;
        }

        .aio-login .login_wrapper_content h4 {
            color: var(--aio-navy);
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            margin: 0 0 18px;
            text-align: center;
        }

        .aio-login .login_wrapper_content form {
            margin-top: 0;
        }

        .aio-login .input-control {
            margin-bottom: 14px;
            position: relative;
        }

        .aio-login .input-control-icon {
            color: var(--aio-blue);
            left: 14px;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
        }

        .aio-login .input-control-input {
            background: var(--aio-surface) !important;
            border: 1px solid var(--aio-line) !important;
            border-radius: 12px !important;
            color: var(--aio-ink) !important;
            font-size: 0.95rem !important;
            font-weight: 500 !important;
            padding: 13px 14px 13px 42px !important;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
            width: 100%;
        }

        .aio-login .input-control-input:focus {
            background: #fff !important;
            border-color: var(--aio-blue) !important;
            box-shadow: 0 0 0 3px rgba(40, 101, 175, 0.15);
            outline: none;
        }

        .aio-login .has-password-toggle .input-control-input {
            padding-right: 44px !important;
        }

        .aio-login .password-toggle {
            background: transparent;
            border: 0;
            color: var(--aio-muted);
            cursor: pointer;
            line-height: 1;
            padding: 8px 10px;
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 2;
        }

        .aio-login .password-toggle:hover,
        .aio-login .password-toggle:focus {
            color: var(--aio-blue);
            outline: none;
        }

        .aio-login .row_gap_24 {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 12px 16px;
            justify-content: space-between;
            margin-bottom: 18px;
            row-gap: 12px;
        }

        .aio-login .checkbox-title,
        .aio-login .row_gap_24 a {
            color: var(--aio-muted);
            font-size: 0.9rem;
        }

        .aio-login .row_gap_24 a {
            color: var(--aio-blue);
            font-weight: 600;
            text-decoration: none;
        }

        .aio-login .row_gap_24 a:hover {
            color: var(--aio-navy);
            text-decoration: underline;
        }

        .aio-login .input-control-input[type="submit"] {
            background: var(--aio-blue) !important;
            border-color: var(--aio-blue) !important;
            border-radius: 999px !important;
            color: #fff !important;
            cursor: pointer;
            font-weight: 700 !important;
            letter-spacing: 0.02em;
            margin-top: 4px;
            padding: 13px 18px !important;
            transition: background 0.2s ease, transform 0.15s ease;
        }

        .aio-login .input-control-input[type="submit"]:hover {
            background: var(--aio-navy) !important;
            border-color: var(--aio-navy) !important;
            transform: translateY(-1px);
        }

        .aio-login .text-danger.text-left {
            display: block;
            font-size: 0.85rem;
            margin: -6px 0 12px;
        }

        .aio-login .aio-login__home {
            color: var(--aio-muted);
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            margin-top: 18px;
            text-align: center;
            text-decoration: none;
        }

        .aio-login .aio-login__home:hover {
            color: var(--aio-blue);
        }

        .aio-login .saas_school_top_five_link_show .title {
            color: var(--aio-navy);
            font-weight: 700;
            margin-bottom: 10px;
        }

        .aio-login .link_to_school,
        .aio-login .row-gap-10 .input-control-input[type="submit"] {
            background: var(--aio-surface);
            border: 1px solid var(--aio-line);
            border-radius: 10px;
            color: var(--aio-navy);
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 10px 8px;
            text-align: center;
            text-decoration: none;
        }

        @media (max-width: 480px) {
            .aio-login .login_wrapper {
                padding: 28px 18px 22px;
            }

            .aio-login .login_wrapper_logo img {
                height: 64px;
                width: 64px;
            }

            .row.row-gap-10 [class*=col-] {
                max-width: 50%;
                width: 50%;
            }
        }
    </style>
</head>

<body>
    <section class="login aio-login" style="{{ $css }}">
        <div class="login_wrapper">
            <div class="login_wrapper_login_content">
                <div class="login_wrapper_logo text-center">
                    <a href="{{ url('/') }}" aria-label="{{ $schoolName }}">
                        <img src="{{ $logoUrl }}" alt="{{ $schoolName }}">
                    </a>
                </div>
                <p class="aio-login__brand">{{ $schoolName }}</p>

                <div class="login_wrapper_content">
                    <h4>{{ $loginTitle }}</h4>
                    @if (!empty($loginSubtitle))
                        <p class="aio-login__subtitle" style="text-align:center;color:var(--aio-muted);margin:-8px 0 16px;font-size:0.92rem;">{{ $loginSubtitle }}</p>
                    @endif
                    <form action="{{ route('login') }}" method="POST">
                        @csrf
                        <input type="hidden" name="username" id="username-hidden">
                        <div class="input-control">
                            <label for="email-address" class="input-control-icon"><i class="fal fa-envelope"></i></label>
                            <input type="text" name="email" id="email-address" class="input-control-input"
                                placeholder="{{ $loginEmailPlaceholder }}" value="{{ old('email') }}">
                        </div>
                        @if ($errors->has('email'))
                            <span class="text-danger text-left mb-15" role="alert">
                                {{ $errors->first('email') }}
                            </span>
                        @endif
                        <div class="input-control has-password-toggle">
                            <label for="password" class="input-control-icon"><i class="fal fa-lock-alt"></i></label>
                            <input type="password" name="password" id="password" class="input-control-input"
                                placeholder="{{ $loginPasswordPlaceholder }}" autocomplete="current-password">
                            <button type="button" class="password-toggle" id="password-toggle"
                                aria-label="Show password" aria-pressed="false">
                                <i class="fal fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @if ($errors->has('password'))
                            <span class="text-danger text-left mb-15" role="alert">
                                {{ $errors->first('password') }}
                            </span>
                        @endif
                        <div class="input-control d-flex flex-wrap row_gap_24">
                            <label for="rememberMe" class="checkbox">
                                <input type="checkbox" class="checkbox-input" name="remember" id="rememberMe"
                                    {{ old('remember') ? 'checked' : '' }}>
                                <span class="checkbox-title">{{ $loginRememberLabel }}</span>
                            </label>
                            <a href="{{ route('recoveryPassord') }}" id="forget">{{ $loginForgotLabel }}</a>
                        </div>
                        <div class="input-control">
                            <input type="submit" class="input-control-input" value="{{ $loginButtonText }}">
                        </div>
                    </form>
                </div>
            </div>

            @if (config('app.app_sync'))
                <div class="row justify-content-center align-items-center">
                    <div class="col-lg-6 col-md-8">
                        <div class="grid__button__layout">
                            @foreach ($users as $user)
                                @if ($user)
                                    <form method="POST" class="loginForm" action="{{ route('login') }}">
                                        @csrf()
                                        <input type="hidden" name="email" value="{{ $user[0]->email }}">
                                        <input type="hidden" name="auto_login" value="true">
                                    </form>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if (config('app.app_sync') && session('domain') == 'school')
                <div class="row justify-content-center align-items-center mt-20">
                    <div class="col-lg-12">
                        <div class="row row-gap-10">
                            @foreach ($users as $user)
                                @if ($user)
                                    <div class="col-4 col-sm-4 col-md-3">
                                        <form method="POST" class="loginForm" action="{{ route('login') }}">
                                            @csrf()
                                            <input type="hidden" name="email" value="{{ $user[0]->email }}">
                                            <input type="hidden" name="auto_login" value="true">
                                            <input type="submit" class="input-control-input"
                                                value="{{ $user[0]->roles->name }}">
                                        </form>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if (config('app.app_sync') && isset($schools) && session('domain') == 'school')
            <div class="saas_school_top_five_link_show mt-4">
                <div class="row row-gap-10 justify-content-center">
                    <div class="col-12">
                        <h6 class="text-center title">{{ __('edulia.schools') }}</h6>
                    </div>
                    @foreach ($schools as $school)
                    <div class="col-4 col-sm-4 col-md-3">
                        <a target="_blank" href="//{{ $school->domain . '.' . config('app.short_url') }}/home" class="link_to_school">{{ Str::limit($school->school_name, 20, '...') }}</a>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <a href="{{ url('/') }}" class="aio-login__home">← {{ $loginHomeLabel }}</a>
        </div>
    </section>

    <script src="{{ asset('public/theme/edulia/js/jquery.min.js') }}"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="{{ asset('public/theme/edulia/js/script.js') }}"></script>
    <script src="{{ asset('public/backEnd/') }}/js/login.js"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            $("#email-address").keyup(function() {
                $("#username-hidden").val($(this).val());
            });

            $("#password-toggle").on("click", function() {
                var input = $("#password");
                var icon = $(this).find("i");
                var showing = input.attr("type") === "text";
                input.attr("type", showing ? "password" : "text");
                icon.toggleClass("fa-eye fa-eye-slash");
                $(this).attr("aria-pressed", showing ? "false" : "true");
                $(this).attr("aria-label", showing ? "Show password" : "Hide password");
            });
        });
    </script>
    <script>
        @if(Session::has('toast_message'))
            toastr.{{ Session::get('toast_message')['type'] }}('{{ Session::get('toast_message')['message'] }}');
        @endif
    </script>
</body>

</html>
