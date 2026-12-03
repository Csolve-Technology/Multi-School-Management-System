@php
    $generalSetting = generalSetting();
    $mapEmbed = pagesetting('google_map_key');
    $editorHtml = pagesetting('google_map_editor');
    $editorText = trim(preg_replace('/\s+/', ' ', strip_tags((string) $editorHtml)));

    $headerBrand = function_exists('headerCmsBrand') ? headerCmsBrand() : [];
    $officeName = $headerBrand['name'] ?? cityBrand('name', 'Mechara-Micheta City Education Office');
    $address = ($headerBrand['address'] ?? null)
        ?: ($generalSetting->address ?? 'Mechara-Mechata City, East Oromia, Ethiopia');
    $phone = ($headerBrand['phone'] ?? null) ?: ($generalSetting->phone ?? '');
    $email = ($headerBrand['email'] ?? null) ?: ($generalSetting->email ?? '');
@endphp
<section class="aio-contact aio-contact--map">
    <div class="aio-contact__intro aio-contact__intro--center">
        <span class="section_title_meta">Location</span>
        <h2 class="aio-contact__title">Find us on the map</h2>
        <p class="aio-contact__lead">Visit the City Education Office or reach us using the details below.</p>
    </div>

    <div class="aio-contact__info-grid">
        @if ($address)
            <div class="aio-contact__info-card">
                <span class="aio-contact__info-icon" aria-hidden="true"><i class="fas fa-map-marker-alt"></i></span>
                <div>
                    <h3>Address</h3>
                    <p>{{ $address }}</p>
                </div>
            </div>
        @endif
        @if ($phone)
            <div class="aio-contact__info-card">
                <span class="aio-contact__info-icon" aria-hidden="true"><i class="fas fa-phone-alt"></i></span>
                <div>
                    <h3>Phone</h3>
                    <p><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a></p>
                </div>
            </div>
        @endif
        @if ($email)
            <div class="aio-contact__info-card">
                <span class="aio-contact__info-icon" aria-hidden="true"><i class="fas fa-envelope"></i></span>
                <div>
                    <h3>Email</h3>
                    <p><a href="mailto:{{ $email }}">{{ $email }}</a></p>
                </div>
            </div>
        @endif
        <div class="aio-contact__info-card">
            <span class="aio-contact__info-icon" aria-hidden="true"><i class="fas fa-building"></i></span>
            <div>
                <h3>Office</h3>
                <p>{{ $officeName }}</p>
            </div>
        </div>
    </div>

    @if ($editorText !== '' && !str_starts_with(strtolower($editorText), 'information'))
        <div class="aio-contact__editor">
            {!! $editorHtml !!}
        </div>
    @endif

    <div class="aio-contact__map-shell">
        <div class="google_map aio-contact__map">
            {!! $mapEmbed !!}
        </div>
    </div>
</section>
