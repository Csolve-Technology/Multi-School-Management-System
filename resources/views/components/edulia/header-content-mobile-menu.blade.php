@php
    $generalSetting = generalSetting();
    $settingsSchoolId = (int) ($generalSetting->school_id
        ?? (app()->bound('school') ? app('school')->id : 1));
    $is_registration_permission = false;
    if (moduleStatusCheck('ParentRegistration')) {
        $reg_setting = Modules\ParentRegistration\Entities\SmRegistrationSetting::where('school_id', $settingsSchoolId)->first();
        $is_registration_position = $reg_setting ? $reg_setting->position : null;
        $is_registration_permission = $reg_setting ? $reg_setting->registration_permission == 1 : false;
    }

    $headerBrand = function_exists('headerCmsBrand') ? headerCmsBrand() : [
        'name' => cityBrand('name', 'Mechara-Micheta City Education Office'),
        'tagline' => __('site.tagline'),
        'phone' => null,
        'email' => null,
        'address' => null,
        'logo' => null,
    ];
    $logoUrl = $headerBrand['logo']
        ?: (function_exists('pbMediaUrl') ? pbMediaUrl(pagesetting('header_menu_image')) : null)
        ?: defaultLogo(optional($generalSetting)->logo);
    $authHref = auth()->check() ? url('/admin-dashboard') : url('/login');
    $authLabel = auth()->check() ? __('edulia.dashboard') : __('common.login');
    $phoneTel = $headerBrand['phone'] ? preg_replace('/\s+/', '', $headerBrand['phone']) : null;
@endphp

<div class="aio-mobile-nav">
    <div class="aio-mobile-nav__header">
        <a href="{{ url('/') }}" class="aio-mobile-nav__brand">
            <img src="{{ $logoUrl }}" alt="{{ $headerBrand['name'] }}">
            <span>
                <strong>{{ $headerBrand['name'] }}</strong>
                <small>{{ $headerBrand['tagline'] }}</small>
            </span>
        </a>
        <a href="{{ $authHref }}" class="aio-mobile-nav__cta">
            <i class="far fa-user" aria-hidden="true"></i>
            <span>{{ $authLabel }}</span>
        </a>
    </div>

    <nav class="aio-mobile-nav__menu" aria-label="{{ __('site.main_menu') }}">
        <ul>
            @foreach ($menus as $menu)
                @if (count($menu->childs) > 0)
                    <li class="has-submenu">
                        <a href="#" data-submenu="pages_{{ $menu->id }}">
                            <span>{{ siteNavLabel($menu->title) }}</span>
                            <i class="ti-angle-right" aria-hidden="true"></i>
                        </a>
                        <div id="pages_{{ $menu->id }}" class="submenu">
                            <div class="submenu-header">
                                <a href="#" data-submenu-close="pages_{{ $menu->id }}">
                                    <i class="ti ti-angle-left" aria-hidden="true"></i>
                                    {{ siteNavLabel($menu->title) }}
                                </a>
                            </div>
                            <ul>
                                @foreach ($menu->childs as $key => $sub_menu)
                                    <li class="has-submenu">
                                        <a @if(count($sub_menu->childs) > 0) data-submenu="Events_{{ $sub_menu->id }}" @endif {{ $sub_menu->is_newtab ? 'target="_blank"' : '' }}
                                            @if ($sub_menu->type == 'dPages')
                                                href="{{ route('view-page', $sub_menu->link) }}"
                                            @endif
                                            @if ($sub_menu->type == 'sPages')
                                                @if ($sub_menu->link == '/login')
                                                    href="{{ auth()->check() ? url('/admin-dashboard') : url('/login') }}"
                                                @else
                                                    href="{{ url('/') }}{{ $sub_menu->link }}"
                                                @endif
                                            @endif
                                            @if ($sub_menu->type == 'dCourse') href="{{ route('course-Details', $sub_menu->element_id) }}" @endif
                                            @if ($sub_menu->type == 'dCourseCategory') href="{{ route('view-course-category', $sub_menu->element_id) }}" @endif
                                            @if ($sub_menu->type == 'dNewsCategory') href="{{ route('view-news-category', $sub_menu->element_id) }}" @endif
                                            @if ($sub_menu->type == 'dNews') href="{{ route('news-Details', $sub_menu->element_id) }}" @endif
                                            @if ($sub_menu->type == 'customLink') href="{{ frontendMenuLink($sub_menu->link) }}" @endif
                                            >
                                            <span>
                                                @if ($sub_menu->link == '/login')
                                                    {{ auth()->check() ? __('edulia.dashboard') : siteNavLabel($sub_menu->title) }}
                                                @else
                                                    {{ siteNavLabel($sub_menu->title) }}
                                                @endif
                                            </span>
                                            @if (count($sub_menu->childs) > 0)
                                                <i class="ti ti-angle-right" aria-hidden="true"></i>
                                            @endif
                                        </a>
                                        @if (count($sub_menu->childs) > 0)
                                            <div id="Events_{{ $sub_menu->id }}" class="submenu">
                                                <div class="submenu-header">
                                                    <a href="#" data-submenu-close="Events_{{ $sub_menu->id }}">
                                                        <i class="ti ti-angle-left" aria-hidden="true"></i>
                                                        {{ siteNavLabel($sub_menu->title) }}
                                                    </a>
                                                </div>
                                                <ul>
                                                    @foreach ($sub_menu->childs as $key => $child_sub_menu)
                                                        <li>
                                                            <a {{ $child_sub_menu->is_newtab ? 'target="_blank"' : '' }}
                                                                @if ($child_sub_menu->type == 'dPages')
                                                                    href="{{ route('view-page', $child_sub_menu->link) }}"
                                                                @endif
                                                                @if ($child_sub_menu->type == 'sPages')
                                                                    @if ($child_sub_menu->link == '/login')
                                                                        href="{{ auth()->check() ? url('/admin-dashboard') : url('/login') }}"
                                                                    @else
                                                                        href="{{ url('/') }}{{ $child_sub_menu->link }}"
                                                                    @endif
                                                                @endif
                                                                @if ($child_sub_menu->type == 'dCourse') href="{{ route('course-Details', $child_sub_menu->element_id) }}" @endif
                                                                @if ($child_sub_menu->type == 'dCourseCategory') href="{{ route('view-course-category', $child_sub_menu->element_id) }}" @endif
                                                                @if ($child_sub_menu->type == 'dNewsCategory') href="{{ route('view-news-category', $child_sub_menu->element_id) }}" @endif
                                                                @if ($child_sub_menu->type == 'dNews') href="{{ route('news-Details', $child_sub_menu->element_id) }}" @endif
                                                                @if ($child_sub_menu->type == 'customLink') href="{{ frontendMenuLink($child_sub_menu->link) }}" @endif
                                                                >
                                                                @if ($child_sub_menu->link == '/login')
                                                                    {{ auth()->check() ? __('edulia.dashboard') : siteNavLabel($child_sub_menu->title) }}
                                                                @else
                                                                    {{ siteNavLabel($child_sub_menu->title) }}
                                                                @endif
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @else
                    <li>
                        <a {{ $menu->is_newtab ? 'target="_blank"' : '' }}
                            @if ($menu->type == 'dPages') href="{{ route('view-page', $menu->link) }}" @endif
                            @if ($menu->type == 'sPages')
                                @if ($menu->link == '/login')
                                    href="{{ auth()->check() ? url('/admin-dashboard') : url('/login') }}"
                                @else
                                    href="{{ url('/') }}{{ $menu->link }}"
                                @endif
                            @endif
                            @if ($menu->type == 'dCourse') href="{{ route('course-Details', $menu->element_id) }}" @endif
                            @if ($menu->type == 'dCourseCategory') href="{{ route('view-course-category', $menu->element_id) }}" @endif
                            @if ($menu->type == 'dNewsCategory') href="{{ route('view-news-category', $menu->element_id) }}" @endif
                            @if ($menu->type == 'dNews') href="{{ route('news-Details', $menu->element_id) }}" @endif
                            @if ($menu->type == 'customLink') href="{{ frontendMenuLink($menu->link) }}" @endif
                            >
                            <span>
                                @if ($menu->link == '/login')
                                    {{ auth()->check() ? __('edulia.dashboard') : siteNavLabel($menu->title) }}
                                @else
                                    {{ siteNavLabel($menu->title) }}
                                @endif
                            </span>
                        </a>
                    </li>
                @endif
            @endforeach

            @if (moduleStatusCheck('ParentRegistration') && $is_registration_permission && $is_registration_permission == 1)
                @if (pagesetting('header-parent-registration-is-show-menu') == 1)
                    <li>
                        <a href="{{ route('parentregistration/registration', $reg_setting->url) }}">
                            <span>{{ __('edulia.student_registration') }}</span>
                        </a>
                    </li>
                @endif
            @endif

            @if (moduleStatusCheck('Saas') && session('domain') == 'school')
                @if (pagesetting('header-school-is-show-menu') == 1)
                    <li>
                        <a href="{{ route('institution-register-new') }}">
                            <span>{{ pagesetting('header-school-menu-label') }}</span>
                        </a>
                    </li>
                @endif
            @endif
        </ul>
    </nav>

    <div class="aio-mobile-nav__footer">
        @if (!empty($headerBrand['address']))
            <a href="{{ url('/contact-us') }}" class="aio-mobile-nav__link">
                <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                <span>{{ $headerBrand['address'] }}</span>
            </a>
        @else
            <a href="{{ url('/contact-us') }}" class="aio-mobile-nav__link">
                <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                <span>{{ __('site.contact') }}</span>
            </a>
        @endif
        @if (!empty($headerBrand['email']))
            <a href="mailto:{{ $headerBrand['email'] }}" class="aio-mobile-nav__link">
                <i class="fas fa-envelope" aria-hidden="true"></i>
                <span>{{ $headerBrand['email'] }}</span>
            </a>
        @endif
        @if (!empty($headerBrand['phone']) && $phoneTel)
            <a href="tel:{{ $phoneTel }}" class="aio-mobile-nav__link">
                <i class="fas fa-phone-alt" aria-hidden="true"></i>
                <span>{{ $headerBrand['phone'] }}</span>
            </a>
        @endif
    </div>
</div>
