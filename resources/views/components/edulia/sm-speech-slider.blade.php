@php
    $featuredCount = max(1, (int) ($featuredCount ?? 3));
    $featured = $speechSliders->take($featuredCount);
    $management = $speechSliders->slice($featuredCount)->values();
@endphp

@if ($speechSliders->isNotEmpty())
    <div class="aio-leadership-content">
        <div class="aio-lead-grid">
            @foreach ($featured as $speechSlider)
                <article class="aio-lead-card">
                    <div class="photo">
                        <img src="{{ asset($speechSlider->image) }}" alt="{{ $speechSlider->name }}">
                    </div>
                    <div class="body">
                        <div class="role">{{ $speechSlider->designation }}</div>
                        <h3>{{ $speechSlider->name }}</h3>
                        <p class="msg">{{ \Illuminate\Support\Str::limit(strip_tags($speechSlider->speech), 140) }}</p>
                        <a href="{{ route('frontend.speech-slider', $speechSlider->id) }}" class="link">
                            {{ __('Read message') }} →
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($management->isNotEmpty())
            <h3 class="aio-mgmt-title">{{ __('Management & Leadership') }}</h3>
            <div class="aio-mgmt-grid">
                @foreach ($management as $speechSlider)
                    <article class="aio-mgmt-card">
                        <img src="{{ asset($speechSlider->image) }}" alt="{{ $speechSlider->name }}">
                        <h4>{{ $speechSlider->name }}</h4>
                        <p>{{ $speechSlider->designation }}</p>
                        <a href="{{ route('frontend.speech-slider', $speechSlider->id) }}">{{ __('Read message') }}</a>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endif
