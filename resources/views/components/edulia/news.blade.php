@if ($news->isEmpty() && auth()->check() && auth()->user()->role_id == 1)
    <p class="text-center text-danger">@lang('edulia.no_data_available_please_go_to') <a target="_blank"
            href="{{ URL::to('/news') }}">@lang('edulia.news')</a></p>
@else
    @foreach ($news as $article)
        <div class="col-lg-{{ $colum }} col-md-6">
            <article class="aio-news-card blog_item">
                <div class="aio-news-card__media blog_item_img">
                    <a href="{{ route('frontend.news-details', $article->id) }}">
                        <img src="{{ asset($article->image) }}" alt="{{ $article->news_title }}">
                    </a>
                </div>
                <div class="aio-news-card__body blog_item_inner">
                    <span class="aio-news-card__date blog_item_meta">{{ dateConvert($article->publish_date) }}</span>
                    <a href="{{ route('frontend.news-details', $article->id) }}" class="aio-news-card__title blog_item_title">
                        {{ $article->news_title }}
                    </a>
                    <p class="aio-news-card__excerpt">
                        {{ \Illuminate\Support\Str::limit(strip_tags($article->news_body), 110) }}
                    </p>
                    <a href="{{ route('frontend.news-details', $article->id) }}" class="aio-news-card__more blog_item_readmore">
                        {{ $readmore ?: __('Read More') }} →
                    </a>
                </div>
            </article>
        </div>
    @endforeach
@endif
