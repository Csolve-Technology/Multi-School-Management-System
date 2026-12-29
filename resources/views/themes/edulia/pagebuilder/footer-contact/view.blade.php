@php
    $generalSetting = generalSetting();
    $headerBrand = function_exists('headerCmsBrand') ? headerCmsBrand() : [
        'name' => null,
        'phone' => null,
        'email' => null,
        'address' => null,
    ];

    $footerText = static function ($value): string {
        return is_string($value) ? trim($value) : '';
    };
    $heading = $footerText(pagesetting('footer_contact_heading')) ?: __('site.contact_address');
    $officeName = $footerText(pagesetting('footer_contact_office_name'))
        ?: ($headerBrand['name'] ?? null)
        ?: ($generalSetting->school_name ?? cityBrand('name', 'Mechara-Micheta City Education Office'));
    $address = $footerText(pagesetting('footer_contact_address'))
        ?: ($headerBrand['address'] ?? null)
        ?: ($generalSetting->address ?? '');
    $phonePrimary = $footerText(pagesetting('footer_contact_phone_primary'))
        ?: ($headerBrand['phone'] ?? null)
        ?: ($generalSetting->phone ?? '');
    $phoneSecondary = $footerText(pagesetting('footer_contact_phone_secondary'));
    $email = $footerText(pagesetting('footer_contact_email'))
        ?: ($headerBrand['email'] ?? null)
        ?: ($generalSetting->email ?? '');
    $hours = $footerText(pagesetting('footer_contact_hours'));
@endphp
<div class="footer-item aio-footer-contact">
    <h5 class="aio-footer-heading">{{ $heading }}</h5>
    @if ($officeName)
        <p class="aio-footer-contact__office">{{ $officeName }}</p>
    @endif
    <ul class="aio-footer-contact__list">
        @if ($address)
            <li>
                <span class="aio-footer-contact__icon" aria-hidden="true"><i class="fas fa-map-marker-alt"></i></span>
                <span>{{ $address }}</span>
            </li>
        @endif
        @if ($phonePrimary)
            <li>
                <span class="aio-footer-contact__icon" aria-hidden="true"><i class="fas fa-phone-alt"></i></span>
                <a href="tel:{{ preg_replace('/\s+/', '', $phonePrimary) }}">{{ $phonePrimary }}</a>
            </li>
        @endif
        @if ($phoneSecondary)
            <li>
                <span class="aio-footer-contact__icon" aria-hidden="true"><i class="fas fa-phone"></i></span>
                <a href="tel:{{ preg_replace('/\s+/', '', $phoneSecondary) }}">{{ $phoneSecondary }}</a>
            </li>
        @endif
        @if ($email)
            <li>
                <span class="aio-footer-contact__icon" aria-hidden="true"><i class="fas fa-envelope"></i></span>
                <a href="mailto:{{ $email }}">{{ $email }}</a>
            </li>
        @endif
        @if ($hours)
            <li>
                <span class="aio-footer-contact__icon" aria-hidden="true"><i class="fas fa-clock"></i></span>
                <span>{{ $hours }}</span>
            </li>
        @endif
    </ul>
</div>
