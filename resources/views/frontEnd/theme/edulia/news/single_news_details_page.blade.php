@extends(config('pagebuilder.site_layout'),['edit' => false ])
@section(config('pagebuilder.site_section'))
{{headerContent()}}
@php
    $gs = generalSetting();
    $categoryName = $news->category->category_name ?? null;
    $rawImage = ltrim(str_replace('\\', '/', (string) ($news->image ?? '')), '/');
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
    $publishLabel = $news->publish_date != '' ? dateConvert($news->publish_date) : '';
    $commentCount = $news->newsComments->count();
@endphp
<style>
    .cmt_rp_fornt{
        padding: 10px 21px;
        font-size: 12px;
        line-height: 0.8;
    }
    .cmt-gap{
        gap: 10px;
    }
</style>

    <section class="bradcrumb_area aio-page-banner">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <div class="bradcrumb_area_inner">
                        <h1>
                            {{ __('edulia.news_details') }}
                            <span>
                                <a href="{{ url('/') }}">{{ __('edulia.home') }}</a> /
                                <a href="{{ url('/blog-list') }}">{{ __('edulia.blog_list') }}</a> /
                                {{ __('edulia.news_details') }}
                            </span>
                        </h1>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section_padding blog aio-news-detail">
        <div class="container">
            <div class="aio-news-detail__layout">
                <article class="aio-news-detail__article blog_details">
                    <div class="aio-news-detail__hero blog_details_img">
                        <img src="{{ $imageUrl }}" alt="{{ $news->news_title }}">
                    </div>

                    <div class="blog_details_wrapper aio-news-detail__content">
                        <div class="aio-news-detail__meta">
                            @if ($categoryName)
                                <span class="aio-news-detail__category">{{ $categoryName }}</span>
                            @endif
                            @if ($publishLabel)
                                <time class="aio-news-detail__date" datetime="{{ $news->publish_date }}">{{ $publishLabel }}</time>
                            @endif
                        </div>

                        <h1 class="aio-news-detail__title">{{ $news->news_title }}</h1>

                        <div class="aio-news-detail__body">
                            {!! $news->news_body !!}
                        </div>

                        <div class="aio-news-detail__nav">
                            <a href="{{ url('/blog-list') }}" class="aio-news-detail__back">
                                <i class="fas fa-arrow-left" aria-hidden="true"></i>
                                {{ __('Back to blog') }}
                            </a>
                        </div>
                    </div>
                </article>

                <div class="aio-news-detail__comments blog_comments">
                    <div class="aio-news-detail__comments-head">
                        <h2>{{ $commentCount }} {{ __('edulia.comments') }}</h2>
                    </div>
                    @include('frontEnd.theme.edulia.news.comment_page', ['newsComments' => $news->newsComments, 'level' => 0])
                </div>

                <div class="aio-news-detail__leave blog_leave_comment normalComment">
                    <h3>{{ __('edulia.leave_a_comment') }}</h3>
                    @if (!auth()->check())
                        <p>{{ __('edulia.Sing in to post your comment or singup if you don’t have any account.') }}</p>
                    @endif
                </div>

                @if (auth()->check() && $news->is_global == 1 && $gs->is_comment == 1)
                    @include('frontEnd.theme.edulia.news.comment_form')
                @elseif(auth()->check() && $news->is_global == 0 && $news->is_comment == 1)
                    @include('frontEnd.theme.edulia.news.comment_form')
                @endif
            </div>
        </div>
    </section>
{{footerContent()}}
@endsection
@pushonce(config('pagebuilder.site_script_var'))
<script>
    $(document).ready(function(){
        $(document).on('click', '.newsReplyBtn', function(e){
            e.preventDefault();
            var commentId = $(this).data('comment-id');
            $('.replyDiv_'+commentId).slideToggle();
            $('.normalComment').slideToggle();
            $('.replyDiv_'+commentId).find('.parentId').val(commentId);
        })
    })
</script>
@endpushonce
