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

    $logoUrl = defaultLogo($gs->logo ?? null);
    $schoolName = cityBrand('name', 'Mechara-Micheta City Education Office');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @if (isset($ttl_rtl) && $ttl_rtl == 1) dir="rtl" class="rtl" @endif>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="icon" href="{{ asset($gs->favicon ?: 'public/uploads/settings/favicon.png') }}" type="image/png" />
    <title>{{ $schoolName }} — @lang('auth.new_password')</title>
    <meta name="_token" content="{!! csrf_token() !!}" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/css/fontawesome.all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/css/style.css') }}">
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
            margin: 0 0 10px;
            text-align: center;
        }

        .aio-login .aio-login__lead {
            color: var(--aio-muted);
            font-size: 0.92rem;
            line-height: 1.55;
            margin: 0 0 20px;
            text-align: center;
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

        .aio-login .text-danger {
            display: block;
            font-size: 0.85rem;
            margin: 6px 0 0;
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

        @media (max-width: 480px) {
            .aio-login .login_wrapper {
                padding: 28px 18px 22px;
            }

            .aio-login .login_wrapper_logo img {
                height: 64px;
                width: 64px;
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
                    <h4>@lang('auth.reset_password')</h4>
                    <p class="aio-login__lead">Choose a new password for your account.</p>

                    <form action="{{ route('storeNewPassword') }}" method="POST">
                        <input type="hidden" name="email" value="{{ $email }}">
                        @csrf
                        <div class="input-control">
                            <label for="new_password" class="input-control-icon"><i class="fal fa-lock-alt"></i></label>
                            <input type="password" name="new_password" id="new_password" class="input-control-input"
                                placeholder="@lang('auth.enter_new_password')" autocomplete="new-password">
                        </div>
                        @if ($errors->has('new_password'))
                            <span class="text-danger text-left" role="alert">
                                {{ $errors->first('new_password') }}
                            </span>
                        @endif
                        <div class="input-control">
                            <label for="confirm_password" class="input-control-icon"><i class="fal fa-lock-alt"></i></label>
                            <input type="password" name="confirm_password" id="confirm_password" class="input-control-input"
                                placeholder="@lang('auth.confirm_new_password')" autocomplete="new-password">
                        </div>
                        @if ($errors->has('confirm_password'))
                            <span class="text-danger text-left" role="alert">
                                {{ $errors->first('confirm_password') }}
                            </span>
                        @endif
                        <div class="input-control">
                            <input type="submit" class="input-control-input" value="Submit">
                        </div>
                    </form>
                </div>
            </div>

            <a href="{{ url('login') }}" class="aio-login__home">← {{ __('Back to login') }}</a>
        </div>
    </section>

    <script src="{{ asset('public/theme/edulia/js/jquery.min.js') }}"></script>
    <script src="{{ asset('public/theme/edulia/js/script.js') }}"></script>
</body>

</html>
