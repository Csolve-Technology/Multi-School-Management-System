@extends(config('pagebuilder.site_layout'), ['edit' => false])
@section(config('pagebuilder.site_section'))
{{ headerContent() }}
@php
    $categoryName = $course->courseCategory->category_name ?? null;
    $rawImage = (string) ($course->image ?? '');
    $imageUrl = null;
    if ($rawImage !== '') {
        $normalized = ltrim(str_replace('\\', '/', $rawImage), '/');
        $candidates = [
            public_path($normalized),
            public_path(preg_replace('#^public/#', '', $normalized)),
            base_path($normalized),
        ];
        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                if (str_starts_with($normalized, 'public/')) {
                    $imageUrl = asset($normalized);
                } else {
                    $imageUrl = asset('public/' . $normalized);
                }
                break;
            }
        }
    }
    if (!$imageUrl) {
        $imageUrl = asset('public/theme/edulia/img/about-img-1.jpg');
    }

    $tabs = [];
    if (!empty(trim(strip_tags((string) $course->outline)))) {
        $tabs[] = ['key' => 'overview', 'label' => __('edulia.overview'), 'html' => $course->outline];
    }
    if (!empty(trim(strip_tags((string) $course->prerequisites)))) {
        $tabs[] = ['key' => 'curriculum', 'label' => __('edulia.curriculum'), 'html' => $course->prerequisites];
    }
    if (!empty(trim(strip_tags((string) $course->resources)))) {
        $tabs[] = ['key' => 'instructors', 'label' => __('edulia.instructors'), 'html' => $course->resources];
    }
    if (!empty(trim(strip_tags((string) $course->stats)))) {
        $tabs[] = ['key' => 'reviews', 'label' => __('edulia.reviews'), 'html' => $course->stats];
    }
@endphp

<section class="bradcrumb_area aio-page-banner">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="bradcrumb_area_inner">
                    <h1>
                        {{ $course->title }}
                        <span>
                            <a href="{{ url('/') }}">{{ __('edulia.home') }}</a> /
                            <a href="{{ url('/course') }}">{{ __('edulia.course') }}</a> /
                            {{ __('edulia.course_details') }}
                        </span>
                    </h1>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section_padding aio-course-detail">
    <div class="container">
        <div class="aio-course-detail__grid">
            <aside class="aio-course-detail__sidebar">
                <div class="aio-course-detail__card aio-course-detail__media-card">
                    <div class="aio-course-detail__media">
                        <img src="{{ $imageUrl }}" alt="{{ $course->title }}">
                    </div>
                    @if ($categoryName)
                        <div class="aio-course-detail__meta">
                            <span class="aio-course-detail__badge">{{ $categoryName }}</span>
                        </div>
                    @endif
                    <div class="aio-course-detail__cta">
                        <a href="{{ url('/contact') }}" class="site_btn">{{ __('Contact Us') }}</a>
                        <a href="{{ url('/course') }}" class="aio-course-detail__link">{{ __('Back to courses') }}</a>
                    </div>
                </div>

                <div class="aio-course-detail__card aio-course-detail__highlights">
                    <h3>{{ __('Program Highlights') }}</h3>
                    <ul>
                        <li><i class="fas fa-graduation-cap" aria-hidden="true"></i>{{ __('Structured academic pathway') }}</li>
                        <li><i class="fas fa-chalkboard-teacher" aria-hidden="true"></i>{{ __('Qualified teaching support') }}</li>
                        <li><i class="fas fa-book-open" aria-hidden="true"></i>{{ __('Curriculum-aligned learning') }}</li>
                        <li><i class="fas fa-users" aria-hidden="true"></i>{{ __('City education oversight') }}</li>
                    </ul>
                </div>
            </aside>

            <div class="aio-course-detail__main">
                <article class="aio-course-detail__card aio-course-detail__intro">
                    <span class="section_title_meta">{{ __('Academic Program') }}</span>
                    <h2>{{ $course->title }}</h2>
                    @if ($categoryName)
                        <p class="aio-course-detail__category">{{ __('Category') }}: <strong>{{ $categoryName }}</strong></p>
                    @endif
                    <div class="aio-course-detail__overview">
                        {!! $course->overview !!}
                    </div>
                </article>

                @if (!empty($tabs))
                    <div class="aio-course-detail__card aio-course-detail__tabs-card">
                        <nav class="aio-course-detail__tabs" aria-label="{{ __('Course details sections') }}">
                            @foreach ($tabs as $index => $tab)
                                <button
                                    type="button"
                                    class="aio-course-detail__tab about-filter {{ $index === 0 ? 'is-active' : '' }}"
                                    data-name="{{ $tab['key'] }}"
                                >
                                    {{ $tab['label'] }}
                                </button>
                            @endforeach
                        </nav>
                        <div class="aio-course-detail__panels">
                            @foreach ($tabs as $index => $tab)
                                <div class="course_details_abouts_item aio-course-detail__panel {{ $tab['key'] }}" @if($index !== 0) style="display:none" @endif>
                                    {!! $tab['html'] !!}
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

@pushonce(config('pagebuilder.site_script_var'))
<script>
    document.querySelectorAll('.about-filter').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            var value = btn.getAttribute('data-name');
            document.querySelectorAll('.about-filter').forEach(function (el) {
                el.classList.toggle('is-active', el === btn);
                el.classList.toggle('active', el === btn);
            });
            document.querySelectorAll('.course_details_abouts_item').forEach(function (item) {
                item.style.display = item.classList.contains(value) ? 'block' : 'none';
            });
        });
    });
</script>
@endpushonce
