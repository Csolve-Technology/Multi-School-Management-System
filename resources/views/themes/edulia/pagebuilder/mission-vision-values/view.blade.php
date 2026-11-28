@php
    $eyebrow = pagesetting('mvv_eyebrow') ?: __('Our Identity');
    $heading = pagesetting('mvv_heading') ?: __('Vision, Mission & Core Values');
    $intro = pagesetting('mvv_intro');
    $visionTitle = pagesetting('mvv_vision_title') ?: __('Vision');
    $visionText = pagesetting('mvv_vision_text');
    $missionTitle = pagesetting('mvv_mission_title') ?: __('Mission');
    $missionText = pagesetting('mvv_mission_text');
    $valuesTitle = pagesetting('mvv_values_title') ?: __('Core Values');
    $values = pagesetting('mvv_values') ?: [];
@endphp
<section class="section_padding aio-mvv">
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

        <div class="aio-mvv__top">
            <article class="aio-mvv-card aio-mvv-card--vision">
                <div class="aio-mvv-card__icon" aria-hidden="true"><i class="fas fa-eye"></i></div>
                <h3>{{ $visionTitle }}</h3>
                <div class="aio-mvv-card__body">{!! $visionText !!}</div>
            </article>
            <article class="aio-mvv-card aio-mvv-card--mission">
                <div class="aio-mvv-card__icon" aria-hidden="true"><i class="fas fa-bullseye"></i></div>
                <h3>{{ $missionTitle }}</h3>
                <div class="aio-mvv-card__body">{!! $missionText !!}</div>
            </article>
        </div>

        @if (!empty($values))
            <div class="aio-mvv__values">
                <h3 class="aio-mvv__values-title">{{ $valuesTitle }}</h3>
                <div class="aio-mvv__values-grid">
                    @foreach ($values as $value)
                        <article class="aio-mvv-value">
                            <div class="aio-mvv-value__icon" aria-hidden="true">
                                <i class="{{ gv($value, 'value_icon') ?: 'fas fa-check' }}"></i>
                            </div>
                            <h4>{{ gv($value, 'value_title') }}</h4>
                            <p>{{ gv($value, 'value_text') }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
