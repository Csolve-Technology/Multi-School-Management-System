<style>
.aio-news {
  background: var(--aio-surface);
}
.aio-news .aio-news-card {
  background: #fff;
  border: 1px solid var(--aio-line);
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 10px 28px rgba(var(--aio-navy-rgb), 0.08);
  height: 100%;
  display: flex;
  flex-direction: column;
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
  margin-bottom: 24px;
}
.aio-news .aio-news-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 18px 40px rgba(var(--aio-navy-rgb), 0.14);
  border-color: var(--aio-blue);
}
.aio-news .aio-news-card__media {
  position: relative;
  aspect-ratio: 16 / 10;
  overflow: hidden;
  background: var(--aio-blue-soft);
}
.aio-news .aio-news-card__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.35s ease;
}
.aio-news .aio-news-card:hover .aio-news-card__media img {
  transform: scale(1.05);
}
.aio-news .aio-news-card__body {
  padding: 20px 20px 22px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  flex: 1;
}
.aio-news .aio-news-card__date {
  color: var(--aio-teal);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.aio-news .aio-news-card__title {
  color: var(--aio-navy);
  font-size: 1.1rem;
  font-weight: 700;
  line-height: 1.35;
  text-decoration: none;
  display: block;
}
.aio-news .aio-news-card__title:hover {
  color: var(--aio-blue);
}
.aio-news .aio-news-card__excerpt {
  margin: 0;
  color: var(--aio-muted);
  font-size: 0.94rem;
  line-height: 1.55;
  flex: 1;
}
.aio-news .aio-news-card__more {
  color: var(--aio-blue);
  font-weight: 700;
  text-decoration: none;
  width: fit-content;
  border-bottom: 2px solid var(--aio-gold);
  padding-bottom: 2px;
  margin-top: 6px;
}
.aio-news .aio-news-card__more:hover {
  color: var(--aio-navy);
}
</style>

<section class="section_padding blog index-blog aio-news">
    <div class="container">
        @if(pagesetting('news_area_sub_heading') || pagesetting('news_area_heading') || pagesetting('news_area__description'))
        <div class="row">
            <div class="col-md-12 text-center">
                <div class="section_title">
                    @empty(!pagesetting('news_area_sub_heading'))
                        <span class="section_title_meta">{{ pagesetting('news_area_sub_heading') }}</span>
                    @endempty
                    @empty(!pagesetting('news_area_heading'))
                        <h2>{{ pagesetting('news_area_heading') }}</h2>
                    @endempty
                    @empty(!pagesetting('news_area__description'))
                        <p>{!! pagesetting('news_area__description') !!}</p>
                    @endempty
                </div>
            </div>
        </div>
        @endif
        <div class="row">
            <x-news
                :colum="pagesetting('news_area_column') ?: 4"
                :count="pagesetting('news_count') ?: 3"
                :readmore="pagesetting('read_more_btn') ?: 'Read More'"
                :sorting="pagesetting('news_sorting') ?: 'desc'"
            ></x-news>
        </div>
    </div>
</section>
