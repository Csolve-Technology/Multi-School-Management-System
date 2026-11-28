<style>
/* Leadership section — inline so page-builder section render always gets the layout */
.aio-leadership .aio-featured-leaders {
  display: flex !important;
  flex-direction: column !important;
  gap: 28px !important;
  margin: 0 0 48px !important;
}
.aio-leadership {
  overflow-x: hidden !important;
}
/* Avoid double .container padding from page-builder wrapper */
.pb-themesection .aio-leadership > .container {
  max-width: none !important;
  width: 100% !important;
  padding-left: 0 !important;
  padding-right: 0 !important;
}
.aio-leadership .aio-leadership-content {
  width: 100% !important;
  max-width: 100% !important;
  box-sizing: border-box !important;
}
.aio-leadership .aio-featured-leader {
  display: flex !important;
  flex-direction: row !important;
  align-items: stretch !important;
  background: #fff !important;
  border: 1px solid var(--aio-line) !important;
  border-radius: 14px !important;
  overflow: hidden !important;
  box-shadow: 0 10px 28px rgba(var(--aio-navy-rgb), 0.1) !important;
  width: 100% !important;
  max-width: 100% !important;
  box-sizing: border-box !important;
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease !important;
  cursor: pointer !important;
}
.aio-leadership .aio-featured-leader:hover {
  transform: translateY(-6px) !important;
  box-shadow: 0 18px 40px rgba(var(--aio-navy-rgb), 0.18) !important;
  border-color: var(--aio-blue) !important;
}
.aio-leadership .aio-featured-leader.is-reversed {
  flex-direction: row-reverse !important;
}
.aio-leadership .aio-featured-leader__media {
  flex: 0 0 280px !important;
  width: 280px !important;
  max-width: 280px !important;
  aspect-ratio: 1 / 1 !important;
  min-height: 280px !important;
  background: linear-gradient(135deg, var(--aio-navy), var(--aio-blue)) !important;
  position: relative !important;
  overflow: hidden !important;
}
.aio-leadership .aio-featured-leader__media img {
  width: 100% !important;
  height: 100% !important;
  aspect-ratio: 1 / 1 !important;
  object-fit: cover !important;
  object-position: center top !important;
  display: block !important;
  margin: 0 !important;
  border-radius: 0 !important;
  position: absolute !important;
  inset: 0 !important;
  transition: transform 0.35s ease !important;
}
.aio-leadership .aio-featured-leader:hover .aio-featured-leader__media img {
  transform: scale(1.05) !important;
}
.aio-leadership .aio-featured-leader__body {
  flex: 1 1 auto !important;
  min-width: 0 !important;
  width: 100% !important;
  padding: 32px 34px !important;
  display: flex !important;
  flex-direction: column !important;
  justify-content: center !important;
  gap: 10px !important;
  text-align: left !important;
  background: #fff !important;
  box-sizing: border-box !important;
}
.aio-leadership .aio-featured-leader__role {
  color: var(--aio-teal) !important;
  font-size: 12px !important;
  font-weight: 700 !important;
  letter-spacing: 0.06em !important;
  text-transform: uppercase !important;
}
.aio-leadership .aio-featured-leader__name {
  margin: 0 !important;
  color: var(--aio-navy) !important;
  font-size: clamp(1.25rem, 2.2vw, 1.75rem) !important;
  font-weight: 700 !important;
  line-height: 1.25 !important;
}
.aio-leadership .aio-featured-leader__msg {
  margin: 0 !important;
  color: var(--aio-muted) !important;
  font-size: 1rem !important;
  line-height: 1.65 !important;
}
.aio-leadership .aio-featured-leader__link {
  display: inline-flex !important;
  margin-top: 8px !important;
  color: var(--aio-blue) !important;
  font-weight: 700 !important;
  text-decoration: none !important;
  width: fit-content !important;
  border-bottom: 2px solid var(--aio-gold) !important;
  padding-bottom: 2px !important;
  background: transparent !important;
  transition: color 0.2s ease !important;
}
.aio-leadership .aio-featured-leader:hover .aio-featured-leader__link {
  color: var(--aio-navy) !important;
}
.aio-leadership .aio-mgmt-block {
  background: #fff !important;
  border: 1px solid var(--aio-line) !important;
  border-radius: 14px !important;
  box-shadow: 0 10px 28px rgba(var(--aio-navy-rgb), 0.1) !important;
  padding: 28px !important;
}
.aio-leadership .aio-mgmt-title {
  margin: 4px 0 20px !important;
  color: var(--aio-navy) !important;
  font-size: 1.35rem !important;
  font-weight: 700 !important;
}
.aio-leadership .aio-mgmt-grid {
  display: grid !important;
  grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
  gap: 20px !important;
  width: 100% !important;
}
.aio-leadership .aio-mgmt-card {
  background: #f4f7fb !important;
  border: 1px solid var(--aio-line) !important;
  border-radius: 14px !important;
  padding: 22px 18px !important;
  text-align: center !important;
  transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease !important;
  height: 100% !important;
  width: 100% !important;
  max-width: 100% !important;
  box-sizing: border-box !important;
}
.aio-leadership .aio-mgmt-card:hover {
  transform: translateY(-6px) !important;
  box-shadow: 0 16px 32px rgba(var(--aio-navy-rgb), 0.14) !important;
  border-color: var(--aio-blue) !important;
  background: #fff !important;
}
.aio-leadership .aio-mgmt-card__photo {
  width: 160px !important;
  height: 160px !important;
  margin: 0 auto 16px !important;
  border-radius: 14px !important;
  overflow: hidden !important;
  border: 3px solid var(--aio-blue-soft) !important;
}
.aio-leadership .aio-mgmt-card__photo img {
  width: 100% !important;
  height: 100% !important;
  object-fit: cover !important;
  display: block !important;
  margin: 0 !important;
  border-radius: 0 !important;
  transition: transform 0.35s ease !important;
}
.aio-leadership .aio-mgmt-card:hover .aio-mgmt-card__photo img {
  transform: scale(1.06) !important;
}
.aio-leadership .aio-mgmt-card h4 {
  margin: 0 0 6px !important;
  color: var(--aio-navy) !important;
  font-size: 1.05rem !important;
  font-weight: 700 !important;
}
.aio-leadership .aio-mgmt-card__role {
  display: block !important;
  color: var(--aio-teal) !important;
  font-size: 0.8rem !important;
  font-weight: 700 !important;
  margin-bottom: 10px !important;
}
.aio-leadership .aio-mgmt-card p {
  margin: 0 0 12px !important;
  color: var(--aio-muted) !important;
  font-size: 0.9rem !important;
  line-height: 1.5 !important;
}
.aio-leadership .aio-mgmt-card a {
  font-weight: 700 !important;
  color: var(--aio-blue) !important;
  text-decoration: none !important;
  background: transparent !important;
}
.aio-leadership .aio-mgmt-card:hover a {
  color: var(--aio-navy) !important;
}
@media (max-width: 991px) {
  .aio-leadership .aio-featured-leader,
  .aio-leadership .aio-featured-leader.is-reversed {
    flex-direction: column !important;
    width: 100% !important;
  }
  .aio-leadership .aio-featured-leader__media {
    flex: 0 0 auto !important;
    width: 100% !important;
    max-width: 100% !important;
    min-height: 0 !important;
    aspect-ratio: 1 / 1 !important;
  }
  .aio-leadership .aio-featured-leader__body {
    width: 100% !important;
    max-width: 100% !important;
    padding: 22px 18px !important;
    box-sizing: border-box !important;
  }
  .aio-leadership .aio-mgmt-block {
    padding: 18px 14px !important;
    width: 100% !important;
    box-sizing: border-box !important;
  }
  .aio-leadership .aio-mgmt-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    width: 100% !important;
  }
}
@media (max-width: 575px) {
  .aio-leadership .container,
  .aio-leadership .aio-leadership-content,
  .aio-leadership .aio-featured-leaders,
  .aio-leadership .aio-mgmt-block,
  .aio-leadership .aio-mgmt-grid,
  .aio-leadership .aio-mgmt-card {
    width: 100% !important;
    max-width: 100% !important;
  }
  .aio-leadership .aio-mgmt-grid {
    grid-template-columns: 1fr !important;
    gap: 14px !important;
  }
  .aio-leadership .aio-mgmt-card__photo {
    width: 140px !important;
    height: 140px !important;
  }
  .aio-leadership .aio-mgmt-card p,
  .aio-leadership .aio-featured-leader__msg {
    max-width: 100% !important;
  }
}
</style>

@php
    $speechStyle = pagesetting('speech_slider_style') ?: 'home';
    $isDirectory = $speechStyle === 'directory';
@endphp
<section class="section_padding home_speech_section aio-leadership {{ $isDirectory ? 'aio-leadership--directory' : '' }}">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="section_title text-center">
                    <span class="section_title_meta">{{ pagesetting('speech_slider_heading') ?: ($isDirectory ? __('City Leadership') : __('Leadership Messages')) }}</span>
                    <h2>{{ pagesetting('speech_slider_sub_heading') ?: ($isDirectory ? __('City Education Management Team') : __('Messages from Our Leaders')) }}</h2>
                </div>
            </div>
        </div>
        <x-sm-speech-slider
            :count="pagesetting('speech_slider_count') ?: 4"
            :style="$speechStyle"
        ></x-sm-speech-slider>
    </div>
</section>
