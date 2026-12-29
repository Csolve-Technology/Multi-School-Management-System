@php
    $generalSetting = generalSetting();
    $headerBrand = function_exists('headerCmsBrand') ? headerCmsBrand() : null;
    $savedBrand = pagesetting('footer_brand_name');
    $brandTitle = (is_string($savedBrand) && trim($savedBrand) !== '')
        ? trim($savedBrand)
        : ($headerBrand['name'] ?? cityBrand('name', 'Mechara-Micheta City Education Office'));

    $aboutText = pagesetting('footer-right-content-text');
    if (is_array($aboutText)) {
        $aboutText = '';
    }
    $aboutText = trim(html_entity_decode(strip_tags((string) $aboutText), ENT_QUOTES, 'UTF-8'));
    if ($aboutText === '') {
        $aboutText = __('Official City Education Office portal for school oversight, academic services, and public information across Mechara-Mechata.');
    }

    $footerThumb = function_exists('pbMediaUrl') ? pbMediaUrl(pagesetting('footer_menu_image')) : null;
    if (!$footerThumb && !empty($headerBrand['logo'])) {
        $footerThumb = $headerBrand['logo'];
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
    <p class="aio-footer-about__text">{!! nl2br(e($aboutText)) !!}</p>
</div>
