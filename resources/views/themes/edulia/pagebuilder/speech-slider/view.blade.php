<section class="section_padding home_speech_section aio-leadership">
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="section_title text-center">
                    <span class="section_title_meta">{{ pagesetting('speech_slider_heading') ?: __('Leadership') }}</span>
                    <h2>{{ pagesetting('speech_slider_sub_heading') ?: __('Featured Leadership') }}</h2>
                </div>
            </div>
        </div>
        <x-sm-speech-slider :count="pagesetting('speech_slider_count') ?: 3"></x-sm-speech-slider>
    </div>
</section>
