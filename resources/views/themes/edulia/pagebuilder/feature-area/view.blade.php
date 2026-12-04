<style>
.aio-features {
  padding: 40px 0 20px !important;
}
.aio-features .aio-feature-grid {
  display: grid !important;
  grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
  gap: 22px !important;
}
.aio-features .aio-feature-card {
  background: #fff !important;
  border: 1px solid var(--aio-line) !important;
  border-radius: 14px !important;
  padding: 28px 24px !important;
  box-shadow: 0 10px 28px rgba(var(--aio-navy-rgb), 0.08) !important;
  height: 100% !important;
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease !important;
  text-align: left !important;
}
.aio-features .aio-feature-card:hover {
  transform: translateY(-6px) !important;
  box-shadow: 0 18px 40px rgba(var(--aio-navy-rgb), 0.16) !important;
  border-color: var(--aio-blue) !important;
}
.aio-features .aio-feature-card__icon {
  width: 72px !important;
  height: 72px !important;
  border-radius: 14px !important;
  overflow: hidden !important;
  background: var(--aio-blue-soft) !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  margin-bottom: 16px !important;
}
.aio-features .aio-feature-card__icon img {
  width: 100% !important;
  height: 100% !important;
  object-fit: cover !important;
  display: block !important;
  margin: 0 !important;
  transition: transform 0.3s ease !important;
}
.aio-features .aio-feature-card:hover .aio-feature-card__icon img {
  transform: scale(1.06) !important;
}
.aio-features .aio-feature-card h4 {
  margin: 0 0 10px !important;
  color: var(--aio-navy) !important;
  font-size: 1.15rem !important;
  font-weight: 700 !important;
}
.aio-features .aio-feature-card p {
  margin: 0 !important;
  color: var(--aio-muted) !important;
  font-size: 0.95rem !important;
  line-height: 1.6 !important;
}
@media (max-width: 991px) {
  .aio-features .aio-feature-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
  }
}
@media (max-width: 575px) {
  .aio-features .aio-feature-grid {
    grid-template-columns: 1fr !important;
  }
}
</style>

<section class="section_padding_off feature aio-features">
    <div class="container">
        @if (!empty(pagesetting('feature_area_items')))
            <div class="aio-feature-grid">
                @foreach (pagesetting('feature_area_items') as $item)
                    <article class="aio-feature-card">
                        @php $featureImg = pbImageSrc(gv($item, 'item_image')); @endphp
                        @if ($featureImg)
                            <div class="aio-feature-card__icon">
                                <img src="{{ $featureImg }}" alt="{{ $item['item_heading'] ?? __('edulia.Image') }}">
                            </div>
                        @endif
                        <h4>{{ $item['item_heading'] }}</h4>
                        <p>{!! strip_tags($item['item_description'], '<br><strong><em><b><i>') !!}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
