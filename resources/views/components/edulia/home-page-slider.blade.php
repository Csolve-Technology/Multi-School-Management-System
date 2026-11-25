@php
    $generalSetting = generalSetting();
    $defaultTitle = 'MM City Education Office';
    $defaultEyebrow = 'All In One School Management System';
    $defaultDescription = __('Official City Education Office portal');
@endphp
<section class="hero_area_slider owl-carousel aio-hero">
    @if ($homeSliders->isEmpty())
        <div class="hero_area" id="slider-1">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-12 p-0">
                        <div class="hero_area_inner">
                            <img src="{{ asset('public/theme/edulia/img/hero-bg-1.jpg') }}" alt="{{ $defaultTitle }}">
                            <div class="aio-hero-caption">
                                <div class="container-fluid aio-header-inner">
                                    <span class="eyebrow">{{ $defaultEyebrow }}</span>
                                    <h1>{{ $defaultTitle }}</h1>
                                    <p>{{ $defaultDescription }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        @foreach ($homeSliders as $homeSlider)
            @php
                $eyebrow = $homeSlider->eyebrow ?: $defaultEyebrow;
                $title = $homeSlider->title ?: $defaultTitle;
                $description = $homeSlider->description ?: $defaultDescription;
            @endphp
            <div class="hero_area" id="slider-{{ $homeSlider->id }}">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-12 p-0">
                            <div class="hero_area_inner">
                                @if ($homeSlider->link)
                                    <a href="{{ $homeSlider->link }}" target="_blank">
                                        <img src="{{ asset($homeSlider->image) }}" alt="{{ $title }}">
                                    </a>
                                @else
                                    <img src="{{ asset($homeSlider->image) }}" alt="{{ $title }}">
                                @endif
                                <div class="aio-hero-caption">
                                    <div class="container-fluid aio-header-inner">
                                        @if ($eyebrow)
                                            <span class="eyebrow">{{ $eyebrow }}</span>
                                        @endif
                                        @if ($title)
                                            <h1>{{ $title }}</h1>
                                        @endif
                                        @if ($description)
                                            <p>{{ $description }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
</section>
