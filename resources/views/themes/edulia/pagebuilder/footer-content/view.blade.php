@php
    $generalSetting = generalSetting();
    $brandTitle = cityBrand('name', 'Mechara-Micheta City Education Office');
    $aboutText = pagesetting('footer-right-content-text');
    if (is_string($aboutText)) {
        $aboutText = trim(strip_tags($aboutText));
    } else {
        $aboutText = '';
    }
    if ($aboutText === '' || str_contains(strtolower($aboutText), 'infixedu') || str_contains(strtolower($aboutText), 'school management software')) {
        $aboutText = __('Official City Education Office portal for school oversight, academic services, and public information across Mechara-Mechata.');
    }

    $footerImage = pagesetting('footer_menu_image');
    $footerThumb = null;
    if (is_array($footerImage) && !empty($footerImage[0])) {
        $item = $footerImage[0];
        if (is_string($item)) {
            $decoded = json_decode($item, true);
            $item = is_array($decoded) ? $decoded : [];
        }
        $footerThumb = $item['thumbnail'] ?? null;
        if ($footerThumb && str_contains($footerThumb, 'mmcityschool.com') && !empty($item['path'])) {
            $footerThumb = asset('public/storage/' . ltrim($item['path'], '/'));
        }
    }
    if (!$footerThumb) {
        $footerThumb = defaultLogo($generalSetting->logo ?? null);
    }
@endphp
<div class="footer-item aio-footer-about">
    <a href="{{ url('/') }}" class="aio-footer-brand">
        @if ($footerThumb)
            <span class="footer-item-logo">
                <img src="{{ $footerThumb }}" alt="{{ $brandTitle }}">
            </span>
        @endif
        <span class="aio-footer-brand__text">
            <strong>{{ $brandTitle }}</strong>
        </span>
    </a>
    <p class="aio-footer-about__text">{{ $aboutText }}</p>
</div>
