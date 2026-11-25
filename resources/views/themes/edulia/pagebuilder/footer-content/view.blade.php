@php
    $generalSetting = generalSetting();
@endphp
<div class="footer-item aio-footer-about">
    @if(pagesetting('footer_menu_image'))
    <a href="{{ url('/') }}" class="footer-item-logo">
        <img src="{{ pagesetting('footer_menu_image') ? pagesetting('footer_menu_image')[0]['thumbnail'] : defaultLogo($generalSetting->logo) }}" alt="{{ $generalSetting->school_name ?? 'Logo' }}">
    </a>
    @endif
    <p>
        {!! pagesetting('footer-right-content-text') !!}
    </p>
    <div class="aio-footer-meta">
        <strong>All In One School Management System</strong>
        @if (!empty($generalSetting->school_name))
            <div>{{ $generalSetting->school_name }}</div>
        @endif
        @if (!empty($generalSetting->phone))
            <div><i class="far fa-phone"></i> {{ $generalSetting->phone }}</div>
        @endif
        @if (!empty($generalSetting->email))
            <div><i class="far fa-envelope"></i> {{ $generalSetting->email }}</div>
        @endif
        @if (!empty($generalSetting->address))
            <div><i class="far fa-map-marker-alt"></i> {{ $generalSetting->address }}</div>
        @endif
    </div>
</div>
