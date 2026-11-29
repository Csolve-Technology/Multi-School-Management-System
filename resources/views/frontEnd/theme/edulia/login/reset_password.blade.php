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
    <title>{{ $schoolName }} — @lang('auth.reset_password')</title>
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

        .aio-login .aio-login__alert {
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 16px;
            padding: 12px 14px;
        }

        .aio-login .aio-login__alert--danger {
            background: #fdecec;
            border: 1px solid #f5c2c2;
            color: #8a1f1f;
        }

        .aio-login .aio-login__success {
            text-align: center;
        }

        .aio-login .aio-login__success-icon {
            align-items: center;
            background: #e8f7ee;
            border-radius: 50%;
            color: #1f9d55;
            display: inline-flex;
            font-size: 1.8rem;
            height: 64px;
            justify-content: center;
            margin-bottom: 14px;
            width: 64px;
        }

        .aio-login .aio-login__success h4 {
            color: #1f9d55;
            margin-bottom: 8px;
        }

        .aio-login .aio-login__success-msg {
            color: var(--aio-muted);
            font-size: 0.95rem;
            margin-bottom: 18px;
        }

        .aio-login .aio-login__next {
            background: var(--aio-surface);
            border: 1px solid var(--aio-line);
            border-radius: 12px;
            color: var(--aio-ink);
            margin: 0 0 20px;
            padding: 14px 16px;
            text-align: left;
        }

        .aio-login .aio-login__next strong {
            color: var(--aio-navy);
            display: block;
            margin-bottom: 8px;
        }

        .aio-login .aio-login__next ul {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .aio-login .aio-login__next li {
            color: var(--aio-muted);
            font-size: 0.88rem;
            margin-bottom: 6px;
        }

        .aio-login .aio-login__next li:last-child {
            margin-bottom: 0;
        }

        .aio-login .aio-login__actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }

        .aio-login .aio-login__btn {
            background: var(--aio-blue);
            border-radius: 999px;
            color: #fff;
            display: inline-flex;
            font-size: 0.9rem;
            font-weight: 700;
            gap: 8px;
            padding: 10px 18px;
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .aio-login .aio-login__btn:hover {
            background: var(--aio-navy);
            color: #fff;
        }

        .aio-login .aio-login__btn--ghost {
            background: var(--aio-surface);
            border: 1px solid var(--aio-line);
            color: var(--aio-navy);
        }

        .aio-login .aio-login__btn--ghost:hover {
            background: #e8f0fa;
            color: var(--aio-navy);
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
                    @if (session()->has('message-success'))
                        <div class="aio-login__success">
                            <div class="aio-login__success-icon" aria-hidden="true">
                                <i class="fas fa-check"></i>
                            </div>
                            <h4>Email Sent Successfully</h4>
                            <p class="aio-login__success-msg">{{ session()->get('message-success') }}</p>

                            <div class="aio-login__next">
                                <strong>What's next?</strong>
                                <ul>
                                    <li>✓ Check your email inbox</li>
                                    <li>✓ Click the reset link in the email</li>
                                    <li>✓ The link expires in 24 hours</li>
                                    <li>✓ Check spam if you don't see it</li>
                                </ul>
                            </div>

                            <div class="aio-login__actions">
                                <a href="{{ url('login') }}" class="aio-login__btn">
                                    <i class="fas fa-arrow-left"></i> Back to Login
                                </a>
                                <a href="{{ route('recoveryPassord') }}" class="aio-login__btn aio-login__btn--ghost">
                                    <i class="fas fa-envelope"></i> Send Another Email
                                </a>
                            </div>
                        </div>
                    @else
                        <h4>@lang('auth.reset_password')</h4>
                        <p class="aio-login__lead">Enter your email address and we'll send you a link to reset your password.</p>

                        @if (session()->has('message-danger'))
                            <div class="aio-login__alert aio-login__alert--danger">
                                {{ session()->get('message-danger') }}
                            </div>
                        @endif

                        <form action="{{ route('email/verify') }}" method="POST">
                            @csrf
                            <div class="input-control">
                                <label for="recovery-email" class="input-control-icon"><i class="fal fa-envelope"></i></label>
                                <input type="email" name="email" id="recovery-email" class="input-control-input"
                                    placeholder="@lang('auth.enter_email_address')" value="{{ old('email') }}">
                            </div>
                            @if ($errors->has('email'))
                                <span class="text-danger text-left" role="alert">
                                    {{ $errors->first('email') }}
                                </span>
                            @endif
                            <div class="input-control">
                                <input type="submit" class="input-control-input" value="Submit">
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <a href="{{ url('login') }}" class="aio-login__home">← {{ __('Back to login') }}</a>
        </div>
    </section>

    <script src="{{ asset('public/theme/edulia/js/jquery.min.js') }}"></script>
    <script src="{{ asset('public/theme/edulia/js/script.js') }}"></script>
</body>

</html>
