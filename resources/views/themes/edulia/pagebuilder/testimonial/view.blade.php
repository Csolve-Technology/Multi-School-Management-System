@pushonce(config('pagebuilder.site_style_var'))
    <link rel="stylesheet" href="{{ asset('public/theme/edulia/packages/carousel/owl.carousel.min.css') }}">
@endpushonce

<style>
.aio-testimonials {
  background: linear-gradient(180deg, var(--aio-surface) 0%, #ffffff 100%) !important;
  position: relative !important;
  z-index: 1 !important;
  overflow: visible !important;
  clear: both !important;
  margin-top: 0 !important;
  padding-top: 70px !important;
  padding-bottom: 70px !important;
}
.aio-testimonials .section_title_meta {
  color: var(--aio-blue) !important;
}
.aio-testimonials .section_title h2 {
  color: var(--aio-navy) !important;
}
.aio-testimonials-wrap {
  position: relative !important;
}
.aio-testimonials .aio-testimonials_slider {
  position: relative !important;
}
.aio-testimonials .aio-testimonial-card {
  background: #fff !important;
  border: 1px solid var(--aio-line) !important;
  border-radius: 16px !important;
  padding: 28px 26px 24px !important;
  box-shadow: 0 12px 30px rgba(var(--aio-navy-rgb), 0.08) !important;
  min-height: 280px !important;
  height: 100% !important;
  display: flex !important;
  flex-direction: column !important;
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease !important;
  position: relative !important;
  text-align: left !important;
}
.aio-testimonials .aio-testimonial-card:hover {
  transform: translateY(-6px) !important;
  box-shadow: 0 20px 42px rgba(var(--aio-navy-rgb), 0.16) !important;
  border-color: var(--aio-blue) !important;
}
.aio-testimonials .aio-testimonial-card__quote {
  position: absolute !important;
  top: 8px !important;
  right: 18px !important;
  font-size: 72px !important;
  line-height: 1 !important;
  color: rgba(var(--aio-blue-rgb), 0.12) !important;
  font-family: Georgia, "Times New Roman", serif !important;
  pointer-events: none !important;
}
.aio-testimonials .aio-testimonial-card__stars {
  display: flex !important;
  gap: 4px !important;
  margin-bottom: 14px !important;
}
.aio-testimonials .aio-testimonial-card__stars i {
  display: inline-flex !important;
}
.aio-testimonials .aio-testimonial-card__stars i svg path {
  fill: var(--aio-line) !important;
}
.aio-testimonials .aio-testimonial-card__stars i.is-filled svg path {
  fill: var(--aio-gold) !important;
}
.aio-testimonials .aio-testimonial-card__text {
  margin: 0 0 22px !important;
  color: #3d4f63 !important;
  font-size: 1.02rem !important;
  line-height: 1.7 !important;
  flex: 1 !important;
}
.aio-testimonials .aio-testimonial-card__person {
  display: flex !important;
  align-items: center !important;
  gap: 12px !important;
  border-top: 1px solid #e8eef5 !important;
  padding-top: 16px !important;
}
.aio-testimonials .aio-testimonial-card__person img {
  width: 52px !important;
  height: 52px !important;
  border-radius: 50% !important;
  object-fit: cover !important;
  border: 3px solid var(--aio-blue-soft) !important;
  margin: 0 !important;
}
.aio-testimonials .aio-testimonial-card__person strong {
  display: block !important;
  color: var(--aio-navy) !important;
  font-size: 0.98rem !important;
  font-weight: 700 !important;
  margin-bottom: 2px !important;
}
.aio-testimonials .aio-testimonial-card__person span {
  display: block !important;
  color: var(--aio-teal) !important;
  font-size: 0.82rem !important;
  font-weight: 600 !important;
}
.aio-testimonials .aio-testimonials_slider .owl-dots,
.aio-testimonials .aio-testimonials_slider .owl-nav {
  display: none !important;
}
@media (max-width: 767px) {
  .aio-testimonials .aio-testimonial-card {
    min-height: 240px !important;
  }
}
</style>

<section class="section_padding tesimonials about aio-testimonials">
    <div class="container">
        <div class="row">
            <div class="col-md-12 text-center">
                <div class="section_title">
                    <span class="section_title_meta">{{ pagesetting('testimonial_sub_heading') ?: __('Community Voices') }}</span>
                    <h2>{{ pagesetting('testimonial_heading') ?: __('What Clients Say About Us') }}</h2>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-12 aio-testimonials-wrap">
                <x-testimonial :count="pagesetting('testionmonial_count')" :sorting="pagesetting('testionmonial_sorting')"></x-testimonial>
            </div>
        </div>
    </div>
</section>

@pushonce(config('pagebuilder.site_script_var'))
    <script src="{{ asset('public/theme/edulia/packages/carousel/owl.carousel.min.js') }}"></script>
    <script>
        $('.aio-testimonials_slider').owlCarousel({
            nav: false,
            dots: false,
            loop: true,
            margin: 20,
            autoplay: true,
            autoplayTimeout: 4500,
            autoplayHoverPause: true,
            responsive: {
                0: { items: 1 },
                768: { items: 2 },
                1200: { items: 3 }
            }
        });
    </script>
@endpushonce
