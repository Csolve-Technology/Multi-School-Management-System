@pushonce(config('pagebuilder.site_style_var'))
<link rel="stylesheet" href="{{asset('public/theme/'.activeTheme().'/packages/zeynep/zeynep.min.css')}}">
<link rel="stylesheet" href="{{asset('public/theme/'.activeTheme().'/themify/themify-icons.min.css')}}">
@endpushonce
@php
    $generalSetting = generalSetting();
    $is_registration_permission = false;
    if (moduleStatusCheck('ParentRegistration')) {
        $reg_setting = Modules\ParentRegistration\Entities\SmRegistrationSetting::where('school_id', $generalSetting->school_id)->first();
        $is_registration_position = $reg_setting ? $reg_setting->position : null;
        $is_registration_permission = $reg_setting ? $reg_setting->registration_permission == 1 : false;
    }

    $schoolId = app()->bound('school') ? app('school')->id : ($generalSetting->school_id ?? 1);
    $preferredLocaleOrder = ['en', 'am', 'om'];
    $siteLanguages = \App\SmLanguage::where('school_id', $schoolId)
        ->whereIn('language_universal', $preferredLocaleOrder)
        ->get()
        ->sortBy(function ($lang) use ($preferredLocaleOrder) {
            return array_search($lang->language_universal, $preferredLocaleOrder, true);
        })
        ->values();

    if ($siteLanguages->isEmpty()) {
        $siteLanguages = \App\SmLanguage::where('school_id', $schoolId)->orderBy('id')->get();
    }

    $currentLocale = app()->getLocale();
    $currentLanguage = $siteLanguages->firstWhere('language_universal', $currentLocale) ?: $siteLanguages->first();
    $currentLocaleLabel = strtoupper($currentLanguage->language_universal ?? $currentLocale);
    if (($currentLanguage->language_universal ?? '') === 'am') {
        $currentLocaleLabel = 'አማ';
    } elseif (($currentLanguage->language_universal ?? '') === 'om') {
        $currentLocaleLabel = 'OM';
    }
@endphp
<header class="heading aio-header">
    <div class="heading_sub">
        <div class="container-fluid aio-header-inner">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="">
                    <nav class="heading_sub_left">
                        <ul>
                            <li>
                                <span>{{ __('All In One School Management System') }}</span>
                            </li>
                            @if (!empty(pagesetting('header-left-menus')))
                                @foreach(pagesetting('header-left-menus') as $rightMenu)
                                    <li>
                                        <a href="{{ gv($rightMenu, 'header-left-menu-icon-url') }}">
                                            <i class="{{gv($rightMenu, 'header-left-menu-icon-class')}}"></i>
                                            {{ gv($rightMenu, 'header-left-menu-label') }}
                                        </a>
                                    </li>
                                @endforeach
                            @endif
                        </ul>
                    </nav>
                </div>
                <div class="text-end">
                    <nav class="heading_sub_right">
                        <ul class='social-links'>
                            @if (!empty(pagesetting('header-right-menus')))
                                @foreach (pagesetting('header-right-menus') as $icon)
                                    <li class='social-links-list'>
                                        <a href="{{ gv($icon, 'header-right-icon-url') }}" target='_blank' class='social-links-list-link'>
                                            <i class="{{ gv($icon, 'header-right-icon-class') }}"></i>
                                            {{ gv($icon, 'header-right-menu-label') }}
                                        </a>
                                    </li>
                                @endforeach
                            @endif
                        </ul>

                        <ul>
                            <li>
                                @if (!auth()->check())
                                    <a href="{{url('/login')}}" class="aio-header-cta">
                                        <i class="far fa-user"></i>
                                        <span>{{ __('edulia.login')}}</span>
                                    </a>
                                @else
                                    <a href="{{url('/admin-dashboard')}}" class="aio-header-cta">
                                        <i class="far fa-user"></i>
                                        <span>{{ __('edulia.dashboard')}}</span>
                                    </a>
                                @endif
                            </li>

                            @if (moduleStatusCheck('ParentRegistration') && $is_registration_permission == 1) 
                                @if (pagesetting('header-parent-registration-is-show-menu') == 1)
                                    <li>
                                        <a href="{{ route('parentregistration/registration', $reg_setting->url) }}" target="{{ pagesetting('header-parent-registration-redirect-menu') == '1' ? '_self' : '_blank' }}">
                                            <i class="{{pagesetting('header-right-parent-registration-menu-icon-class')}}"></i>
                                            {{ pagesetting('header-parent-registration-menu-label') }}
                                        </a>
                                    </li>
                                @endif
                            @endif
                        
                            @if (moduleStatusCheck('Saas') && session('domain') == 'school')
                                @if (pagesetting('header-school-is-show-menu') == 1)
                                    <li>
                                        <a href="{{ route('institution-register-new') }}" target="{{ pagesetting('header-school-redirect-menu') == '1' ? '_self' : '_blank' }}">
                                            <i class="{{pagesetting('header-school-menu-icon-class')}}"></i>
                                            {{ pagesetting('header-school-menu-label') }}
                                        </a>
                                    </li>
                                @endif
                            @endif
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
    
    <div class="heading_mobile aio-mobile-bar">
        <button type="button" class="aio-mobile-bar__toggle heading_mobile_thum" aria-label="{{ __('Open menu') }}">
            <span class="aio-mobile-bar__burger" aria-hidden="true">
                <i></i><i></i><i></i>
            </span>
        </button>

        <a href="{{ url('/') }}" class="aio-mobile-bar__brand heading_logo">
            <img src="{{ pagesetting('header_menu_image') ? pagesetting('header_menu_image')[0]['thumbnail'] : defaultLogo($generalSetting->logo) }}" alt="MM City Education Office">
            <span class="aio-mobile-bar__brand-text">
                <strong>MM City</strong>
                <small>{{ __('Education Office') }}</small>
            </span>
        </a>

        <div class="aio-mobile-bar__actions">
            @if (!empty(pagesetting('header_menu_search')) && pagesetting('header_menu_search') == 1)
                <button type="button" class="aio-mobile-bar__icon-btn" data-mobile-search aria-label="{{ __('Search') }}">
                    <i class="far fa-search" aria-hidden="true"></i>
                </button>
            @endif
            @if ($siteLanguages->count() > 1)
                <div class="aio-lang-switch">
                    <button type="button" class="aio-lang-switch__btn" aria-expanded="false" aria-haspopup="true" data-aio-lang-toggle>
                        <i class="fas fa-globe" aria-hidden="true"></i>
                        <span>{{ $currentLocaleLabel }}</span>
                        <i class="fas fa-chevron-down aio-lang-switch__caret" aria-hidden="true"></i>
                    </button>
                    <div class="aio-lang-switch__menu" hidden>
                        @foreach ($siteLanguages as $lang)
                            @php
                                $code = $lang->language_universal;
                                $short = strtoupper($code);
                                if ($code === 'am') { $short = 'አማ'; }
                                if ($code === 'om') { $short = 'OM'; }
                            @endphp
                            <a href="{{ url('locale/' . $code) }}"
                               class="aio-lang-switch__item {{ $code === $currentLocale ? 'is-active' : '' }}">
                                <span class="aio-lang-switch__code">{{ $short }}</span>
                                <span class="aio-lang-switch__name">{{ $lang->native ?: $lang->language_name }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <form action="#" class="heading_main_search m_s aio-mobile-bar__search">
            <div class="input-control">
                <label for="search" class="input-control-icon"><i class="far fa-search"></i></label>
                <input type="search" name="search" id="search" class="input-control-input"
                    placeholder="{{ pagesetting('header_menu_search_placeholder') ?: __('Search') }}" required>
            </div>
        </form>
    </div>

    <div class="heading_main">
        <div class="container-fluid aio-header-inner">
            <div class="row align-items-center">
                <div class="col-lg-3 col-md-3 my-auto">
                    <div class="d-flex align-items-center">
                        <a href="{{url('/')}}" class="heading_main_logo mobile-menu-left">
                            <img src="{{pagesetting('header_menu_image') ? pagesetting('header_menu_image')[0]['thumbnail'] : defaultLogo($generalSetting->logo) }}" alt="{{ $generalSetting->school_name ?? 'City Education Office' }}">
                        </a>
                        <div class="aio-brand-text">
                            <strong>MM City Education Office</strong>
                            <span>All In One School Management System</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 col-md-6">
                    <x-header-content-menu></x-header-content-menu>
                </div>
                <div class="col-lg-3 col-md-3 text-end mobile-none">
                    <div class="aio-header-tools">
                        @if ($siteLanguages->count() > 1)
                            <div class="aio-lang-switch aio-lang-switch--main">
                                <button type="button" class="aio-lang-switch__btn" aria-expanded="false" aria-haspopup="true" data-aio-lang-toggle>
                                    <i class="fas fa-globe" aria-hidden="true"></i>
                                    <span>{{ $currentLocaleLabel }}</span>
                                    <i class="fas fa-chevron-down aio-lang-switch__caret" aria-hidden="true"></i>
                                </button>
                                <div class="aio-lang-switch__menu" hidden>
                                    @foreach ($siteLanguages as $lang)
                                        @php
                                            $code = $lang->language_universal;
                                            $short = strtoupper($code);
                                            if ($code === 'am') { $short = 'አማ'; }
                                            if ($code === 'om') { $short = 'OM'; }
                                        @endphp
                                        <a href="{{ url('locale/' . $code) }}"
                                           class="aio-lang-switch__item {{ $code === $currentLocale ? 'is-active' : '' }}">
                                            <span class="aio-lang-switch__code">{{ $short }}</span>
                                            <span class="aio-lang-switch__name">{{ $lang->native ?: $lang->language_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (!empty(pagesetting('header_menu_search')) && pagesetting('header_menu_search') == 1)
                            <form action='#' methods='GET' class="heading_main_search">
                                <div class="input-control">
                                    <input type="search" class="input-control-input" placeholder='{{pagesetting('header_menu_search_placeholder')}}' required>
                                    <button type='submit' class="input-control-icon"><i class="far fa-search"></i></button>
                                </div>
                            </form>
                        @else
                            @if (!auth()->check())
                                <a href="{{ url('/login') }}" class="aio-header-cta d-none d-md-inline-flex">
                                    <i class="far fa-user"></i>
                                    <span>{{ __('edulia.login') }}</span>
                                </a>
                            @else
                                <a href="{{ url('/admin-dashboard') }}" class="aio-header-cta d-none d-md-inline-flex">
                                    <i class="far fa-tachometer-alt"></i>
                                    <span>{{ __('edulia.dashboard') }}</span>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
<div class="clear_head"></div>


<!-- mobile menu -->
<div class="heading_mobile_menu zeynep">
    <x-header-content-mobile-menu></x-header-content-mobile-menu>
</div>
<!-- mobile menu -->


@pushonce(config('pagebuilder.site_script_var'))
    <script src="{{ asset('public/theme/'.activeTheme().'/packages/zeynep/zeynep.min.js') }}"></script>
    <script>
        $(document).ready(function(){
            // MOBILE MENU ACTIVE JS
            var zeynep = $('.zeynep').zeynep({})
            $('.heading_mobile_thum').on('click', function() {
                zeynep.open()
                $('.bg-shade').fadeIn();
            })
            $('.bg-shade').on('click', function() {
                zeynep.close()
                $('.bg-shade').fadeOut();
            })

            $('[data-mobile-search]').on('click', function(e) {
                e.stopPropagation();
                $('.m_s').fadeToggle('fast')
            });
            $(document).on('click', function(e) {
                if (!$(e.target).is('.m_s *')) {
                    $('.m_s').fadeOut('fast')
                }
            })

            $('[data-aio-lang-toggle]').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var $wrap = $(this).closest('.aio-lang-switch');
                var $menu = $wrap.find('.aio-lang-switch__menu');
                var open = !$menu.prop('hidden');
                $('.aio-lang-switch__menu').prop('hidden', true);
                $('[data-aio-lang-toggle]').attr('aria-expanded', 'false');
                $menu.prop('hidden', open);
                $(this).attr('aria-expanded', open ? 'false' : 'true');
            });

            $(document).on('click', function() {
                $('.aio-lang-switch__menu').prop('hidden', true);
                $('[data-aio-lang-toggle]').attr('aria-expanded', 'false');
            });

            $('.aio-lang-switch__menu').on('click', function(e) {
                e.stopPropagation();
            });
        });
    </script>
@endpushonce