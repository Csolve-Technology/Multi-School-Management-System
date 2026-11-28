@php
    $isDirectory = ($style ?? 'home') === 'directory';
@endphp

@if ($featuredLeaders->isNotEmpty() || $managementLeaders->isNotEmpty())
    <div class="aio-leadership-content {{ $isDirectory ? 'aio-leadership-content--directory' : '' }}">
        @if (!$isDirectory && $featuredLeaders->isNotEmpty())
            <div class="aio-featured-leaders">
                @foreach ($featuredLeaders as $index => $leader)
                    <article class="aio-featured-leader {{ $index % 2 === 1 ? 'is-reversed' : '' }}">
                        <div class="aio-featured-leader__media">
                            <img src="{{ asset($leader->image) }}" alt="{{ $leader->name }}">
                        </div>
                        <div class="aio-featured-leader__body">
                            <span class="aio-featured-leader__role">{{ $leader->designation }}</span>
                            <h3 class="aio-featured-leader__name">{{ $leader->name }}</h3>
                            <p class="aio-featured-leader__msg">{{ \Illuminate\Support\Str::limit(strip_tags($leader->speech), 280) }}</p>
                            <a href="{{ route('frontend.speech-slider', $leader->id) }}" class="aio-featured-leader__link">
                                {{ __('Read full message') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($managementLeaders->isNotEmpty())
            @if ($isDirectory)
                <div class="aio-dir-grid">
                    @foreach ($managementLeaders as $leader)
                        <article class="aio-dir-card">
                            <div class="aio-dir-card__photo">
                                <img src="{{ asset($leader->image) }}" alt="{{ $leader->name }}">
                            </div>
                            <div class="aio-dir-card__body">
                                <span class="aio-dir-card__role">{{ $leader->designation }}</span>
                                <h3 class="aio-dir-card__name">{{ $leader->name }}</h3>
                                <p class="aio-dir-card__msg">{{ \Illuminate\Support\Str::limit(strip_tags($leader->speech), 140) }}</p>
                                <a href="{{ route('frontend.speech-slider', $leader->id) }}" class="aio-dir-card__link">
                                    {{ __('View profile') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="aio-mgmt-block">
                    <div class="aio-mgmt-block__head">
                        <span class="section_title_meta">{{ __('City Leadership') }}</span>
                        <h3 class="aio-mgmt-title">{{ __('City Administration & Education Management') }}</h3>
                    </div>
                    <div class="aio-mgmt-grid">
                        @foreach ($managementLeaders as $leader)
                            <article class="aio-mgmt-card">
                                <div class="aio-mgmt-card__photo">
                                    <img src="{{ asset($leader->image) }}" alt="{{ $leader->name }}">
                                </div>
                                <h4>{{ $leader->name }}</h4>
                                <span class="aio-mgmt-card__role">{{ $leader->designation }}</span>
                                <p>{{ \Illuminate\Support\Str::limit(strip_tags($leader->speech), 120) }}</p>
                                <a href="{{ route('frontend.speech-slider', $leader->id) }}">{{ __('Read message') }}</a>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>
@endif
