<div class="aio-testimonials_slider owl-carousel">
    @foreach ($testimonials as $testimonial)
        @php
            $photo = file_exists(@$testimonial->image)
                ? asset($testimonial->image)
                : asset('public/uploads/staff/demo/staff.jpg');
            $rating = max(0, min(5, (int) ($testimonial->star_rating ?? 5)));
        @endphp
        <div class="aio-testimonial-card">
            <div class="aio-testimonial-card__quote" aria-hidden="true">“</div>
            <div class="aio-testimonial-card__stars">
                @for ($i = 1; $i <= 5; $i++)
                    <i class="{{ $i <= $rating ? 'is-filled' : 'is-empty' }}">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 19.021 18.09" aria-hidden="true">
                            <path d="M12,17,6.122,20.59l1.6-6.7L2.49,9.41l6.865-.55L12,2.5l2.645,6.36,6.866.55L16.28,13.89l1.6,6.7Z"
                                transform="translate(-2.49 -2.5)" />
                        </svg>
                    </i>
                @endfor
            </div>
            <p class="aio-testimonial-card__text">
                {{ \Illuminate\Support\Str::limit(strip_tags($testimonial->description), 180) }}
            </p>
            <div class="aio-testimonial-card__person">
                <img src="{{ $photo }}" alt="{{ $testimonial->name }}">
                <div>
                    <strong>{{ $testimonial->name }}</strong>
                    <span>
                        {{ $testimonial->designation }}
                        @if (!empty($testimonial->institution_name))
                            · {{ $testimonial->institution_name }}
                        @endif
                    </span>
                </div>
            </div>
        </div>
    @endforeach
</div>
