@extends(config('pagebuilder.site_layout'), ['edit' => false])
<title>{{ __('edulia.blog_list') }} </title>
@section(config('pagebuilder.site_section'))
{{headerContent()}}
@php
    $gs = generalSetting();
    $blogItems = $blogs->paginate(5);
    $recentItems = ($gs->recent_blog == 1) ? $blogs->orderBy('id', 'desc')->paginate(3) : collect();
@endphp
    <section class="bradcrumb_area aio-page-banner">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="bradcrumb_area_inner">
                        <h1>
                            {{ __('edulia.blog_list') }}
                            <span>
                                <a href="{{ url('/') }}">{{ __('edulia.home') }}</a> / {{ __('edulia.blog_list') }}
                            </span>
                        </h1>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section_padding blog aio-blog-list">
        <div class="container">
            <div class="aio-blog-list__layout">
                <div class="aio-blog-list__main" id="dynamicLoadMoreData">
                    @forelse ($blogItems as $item)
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
                    @empty
                        <div class="aio-blog-empty">
                            <h3>{{ __('No posts found') }}</h3>
                            <p>{{ __('Check back soon for updates from the City Education Office.') }}</p>
                        </div>
                    @endforelse
                </div>

                @if ($gs->blog_search == 1 || $gs->recent_blog == 1)
                    <aside class="aio-blog-list__sidebar">
                        <div class="blog_widget aio-blog-sidebar">
                            @if ($gs->blog_search == 1)
                                <div class="blog_widget_search aio-blog-sidebar__search">
                                    <label for="blogallcontentsearch" class="blog_widget_search_icon" aria-label="{{ __('edulia.search') }}">
                                        <i class="far fa-search"></i>
                                    </label>
                                    <input type="text" class="input-control-input" placeholder="{{ __('edulia.search') }}" id="blogallcontentsearch">
                                </div>
                            @endif

                            @if ($gs->recent_blog == 1)
                                <div class="blog_widget_item aio-blog-sidebar__recent">
                                    <h5>{{ __('edulia.recent_blog') }}</h5>
                                    <ul class="aio-blog-sidebar__list">
                                        @foreach ($recentItems as $blog)
                                            @php
                                                $recentCategory = $blog->category->category_name ?? null;
                                            @endphp
                                            <li class="blog_widget_item_recentnews aio-blog-sidebar__item">
                                                <a href="{{ route('frontend.news-details', $blog->id) }}">{{ $blog->news_title }}</a>
                                                <p>
                                                    <span>{{ dateConvert($blog->publish_date) }}</span>
                                                    @if ($recentCategory)
                                                        <span class="aio-blog-sidebar__cat">{{ $recentCategory }}</span>
                                                    @endif
                                                </p>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </aside>
                @endif

                <div class="aio-blog-list__more">
                    <div class="load_more">
                        <a href="#" class="site_btn load_more_blog_btn">{{ __('edulia.load_more') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
{{footerContent()}}
@endsection
@pushonce(config('pagebuilder.site_script_var'))
    <script>
        $("#blogallcontentsearch").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $(".searchBlogContent").filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
            });
        });

        $(document).on('click', '.load_more_blog_btn', function (e) {
            e.preventDefault();
            var totalBlog = $('.searchBlogContent').length;
            $.ajax({
                url: "{{ route('frontend.load-more-blog-list') }}",
                method: "POST",
                data: {
                    skip: totalBlog,
                    _token: "{{ csrf_token() }}",
                },
                success: function (response) {
                    if (totalBlog == response.total_data) {
                        $('.load_more_blog_btn').hide();
                    } else {
                        $('#dynamicLoadMoreData').append(response.html);
                    }
                }
            })
        })
    </script>
@endpushonce
