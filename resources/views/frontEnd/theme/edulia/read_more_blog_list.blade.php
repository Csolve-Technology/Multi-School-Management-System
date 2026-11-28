@foreach ($blogs as $item)
    @php
        $rawImage = ltrim(str_replace('\\', '/', (string) ($item->image ?? '')), '/');
        $imageUrl = asset('public/theme/edulia/img/about-img-1.jpg');
        if ($rawImage !== '') {
            $candidates = [
                public_path($rawImage),
                public_path(preg_replace('#^public/#', '', $rawImage)),
                base_path($rawImage),
            ];
            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    $imageUrl = str_starts_with($rawImage, 'public/')
                        ? asset($rawImage)
                        : asset('public/' . $rawImage);
                    break;
                }
            }
        }
        $excerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $item->news_body))), 160, '...');
        $categoryName = $item->category->category_name ?? null;
    @endphp
    <article class="blog_card_wrapper searchBlogContent aio-blog-card">
        <a href="{{ route('frontend.news-details', $item->id) }}" class="aio-blog-card__media">
            <img src="{{ $imageUrl }}" alt="{{ $item->news_title }}">
        </a>
        <div class="blog_card_wrapper_content aio-blog-card__body">
            <div class="aio-blog-card__meta">
                @if ($categoryName)
                    <span class="aio-blog-card__category">{{ $categoryName }}</span>
                @endif
                <time class="aio-blog-card__date" datetime="{{ $item->publish_date }}">{{ dateConvert($item->publish_date) }}</time>
            </div>
            <a href="{{ route('frontend.news-details', $item->id) }}" class="blog_card_wrapper_content_title aio-blog-card__title">{{ $item->news_title }}</a>
            <p class="aio-blog-card__excerpt">{{ $excerpt }}</p>
            <a href="{{ route('frontend.news-details', $item->id) }}" class="aio-blog-card__link">
                {{ __('edulia.read_more') }}
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </article>
@endforeach
