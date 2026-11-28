@php
    $mode = pagesetting('sms_benefits_mode') ?: 'full';
    $eyebrow = pagesetting('sms_benefits_eyebrow') ?: __('All-in-One SMS');
    $heading = pagesetting('sms_benefits_heading') ?: __('Benefits of the All-in-One School Management System');
    $intro = pagesetting('sms_benefits_intro');
    $items = pagesetting('sms_benefits_items') ?: [];
    $button = pagesetting('sms_benefits_button');
    $buttonLink = pagesetting('sms_benefits_button_link') ?: '/aboutus-page';

    $image = pagesetting('sms_benefits_image');
    $imageUrl = null;
    if (is_array($image) && !empty($image[0])) {
        $file = $image[0];
        if (is_string($file)) {
            $decoded = json_decode($file, true);
            $file = is_array($decoded) ? $decoded : [];
        }
        $path = isset($file['path']) ? ltrim(str_replace('\\', '/', $file['path']), '/') : '';
        if ($path !== '') {
            if (str_starts_with($path, 'theme/') || str_starts_with($path, 'public/')) {
                $imageUrl = asset(str_starts_with($path, 'public/') ? $path : 'public/' . $path);
            } else {
                $relative = 'public/storage/' . $path;
                $imageUrl = asset(dirname($relative) . '/' . rawurlencode(basename($relative)));
            }
        } elseif (!empty($file['thumbnail'])) {
            $imageUrl = str_replace(' ', '%20', $file['thumbnail']);
        }
    }
@endphp

@if ($mode === 'home')
    <section class="section_padding aio-sms-home">
        <div class="container">
            <div class="aio-sms-home__grid">
                <div class="aio-sms-home__content">
                    <span class="section_title_meta">{{ $eyebrow }}</span>
                    <h2>{{ $heading }}</h2>
                    @if ($intro)
                        <p class="aio-sms-home__intro">{{ $intro }}</p>
                    @endif

                    @if (!empty($items))
                        <div class="aio-sms-home__list">
                            @foreach ($items as $item)
                                <article class="aio-sms-home__item">
                                    <span class="aio-sms-home__icon" aria-hidden="true">
                                        <i class="{{ gv($item, 'benefit_icon') ?: 'fas fa-check' }}"></i>
                                    </span>
                                    <div>
                                        <h3>{{ gv($item, 'benefit_title') }}</h3>
                                        <p>{{ gv($item, 'benefit_text') }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    @if ($button)
                        <a href="{{ url($buttonLink) }}" class="site_btn aio-sms-home__btn">{{ $button }}</a>
                    @endif
                </div>

                <div class="aio-sms-home__media">
                    @if ($imageUrl)
                        <img src="{{ $imageUrl }}" alt="{{ strip_tags($heading) }}">
                    @else
                        <div class="aio-sms-home__media-fallback" aria-hidden="true">
                            <span>{{ __('All-in-One School Management System') }}</span>
                        </div>
                    @endif
                    <span class="aio-sms-home__accent" aria-hidden="true"></span>
                </div>
            </div>
        </div>
    </section>
@else
    <section class="section_padding aio-sms-benefits">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="section_title">
                        <span class="section_title_meta">{{ $eyebrow }}</span>
                        <h2>{{ $heading }}</h2>
                        @if ($intro)
                            <p>{{ $intro }}</p>
                        @endif
                    </div>
                </div>
            </div>
            @if (!empty($items))
                <div class="aio-sms-benefits__grid">
                    @foreach ($items as $item)
                        <article class="aio-sms-benefits__card">
                            <div class="aio-sms-benefits__icon" aria-hidden="true">
                                <i class="{{ gv($item, 'benefit_icon') ?: 'fas fa-check' }}"></i>
                            </div>
                            <h3>{{ gv($item, 'benefit_title') }}</h3>
                            <p>{{ gv($item, 'benefit_text') }}</p>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
