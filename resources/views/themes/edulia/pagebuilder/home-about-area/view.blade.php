@php
    $aboutImage = pagesetting('home_about_area_image');
    $aboutImageUrl = null;
    if (!empty($aboutImage[0]) && is_array($aboutImage[0])) {
        $file = $aboutImage[0];
        if (!empty($file['path'])) {
            $relative = 'public/storage/' . ltrim(str_replace('\\', '/', $file['path']), '/');
            $aboutImageUrl = asset(dirname($relative) . '/' . rawurlencode(basename($relative)));
        } elseif (!empty($file['thumbnail'])) {
            $aboutImageUrl = str_replace(' ', '%20', $file['thumbnail']);
        }
    }
@endphp
<section class="section_padding about_us aio-about aio-home-about">
    <div class="container">
        <div class="row align-items-center gy-4">
            <div class="col-lg-5 col-md-6">
                @if ($aboutImageUrl)
                    <div class="aio-home-about__media">
                        <img src="{{ $aboutImageUrl }}" alt="{{ __('About') }}">
                    </div>
                @endif
            </div>
            <div class="col-lg-6 offset-lg-1 col-md-6">
                <div class="aio-home-about__content">
                    <span class="section_title_meta">{{ __('About') }}</span>
                    <h3>{{ pagesetting('home_about_area_header') }}</h3>
                    <div class="aio-home-about__desc">{!! pagesetting('home_about_area_description') !!}</div>
                    @if (!empty(pagesetting('home_about_area_items')))
                        <ul class="aio-home-about__bullets">
                            @foreach (pagesetting('home_about_area_items') as $item)
                                <li><i class="far fa-check" aria-hidden="true"></i>{{ $item['item_heading'] ?? '' }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="aio-home-about__actions">
                        @if (pagesetting('home_about_area_phone'))
                            <a class="aio-home-about__phone" href="tel:{{ preg_replace('/\s+/', '', pagesetting('home_about_area_phone')) }}">
                                <i class="fas fa-phone-alt" aria-hidden="true"></i>
                                {{ pagesetting('home_about_area_phone') }}
                            </a>
                        @endif
                        @if (!empty(pagesetting('home_about_area_button')))
                            <a href="{{ pagesetting('home_about_area_button_link') }}" class="site_btn">{{ pagesetting('home_about_area_button') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
