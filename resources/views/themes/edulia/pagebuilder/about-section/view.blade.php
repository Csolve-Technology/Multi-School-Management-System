@php
    $heading = pagesetting('about_area_heading') ?: __('About the City Education Office');
    $description = pagesetting('about_area_description');
    $alignment = trim((string) pagesetting('alignment_left_right'));
    $image = pagesetting('about_area_img_1');
    $imageUrl = null;
    if (is_array($image) && !empty($image[0])) {
        $file = $image[0];
        if (is_string($file)) {
            $decoded = json_decode($file, true);
            $file = is_array($decoded) ? $decoded : [];
        }
        if (!empty($file['path'])) {
            $imageUrl = asset('public/storage/' . ltrim(str_replace('\\', '/', $file['path']), '/'));
        } elseif (!empty($file['thumbnail'])) {
            $imageUrl = $file['thumbnail'];
        }
    }
@endphp
<section class="section_padding about_us aio-about">
    <div class="container">
        <div class="row align-items-center gy-4 {{ $alignment }}">
            <div class="col-lg-6 col-md-6">
                <div class="aio-about__media">
                    @if ($imageUrl)
                        <img src="{{ $imageUrl }}" alt="{{ strip_tags($heading) }}">
                    @else
                        <div class="aio-about__media-fallback" aria-hidden="true"></div>
                    @endif
                    <span class="aio-about__accent" aria-hidden="true"></span>
                </div>
            </div>
            <div class="col-lg-5 offset-lg-1 col-md-6">
                <div class="aio-about__content">
                    <span class="section_title_meta">{{ __('About Us') }}</span>
                    <h2 class="aio-about__title">{{ $heading }}</h2>
                    <div class="aio-about__desc">{!! $description !!}</div>

                    @if (!empty(pagesetting('about_area_list_items')))
                        <div class="aio-about__points">
                            @foreach (pagesetting('about_area_list_items') as $item)
                                <article class="aio-about__point">
                                    <div class="aio-about__point-icon" aria-hidden="true">
                                        @if (!empty($item['item_image'][0]['thumbnail']))
                                            <img src="{{ $item['item_image'][0]['thumbnail'] }}" alt="">
                                        @else
                                            <i class="fas fa-check"></i>
                                        @endif
                                    </div>
                                    <div class="aio-about__point-body">
                                        <h3>{{ $item['item_heading'] ?? '' }}</h3>
                                        <p>{{ $item['item_description'] ?? '' }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
