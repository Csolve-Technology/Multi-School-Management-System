<div class="footer-item aio-footer-links">
    @php
        $widgetHeading = pagesetting('footer-widget-heading');
        $widgetHeading = is_string($widgetHeading) ? trim($widgetHeading) : '';
    @endphp
    <h5 class="aio-footer-heading">{{ $widgetHeading !== '' ? $widgetHeading : __('site.quick_links') }}</h5>
    <ul class="footer-item-links aio-footer-links__list">
        @if (!empty(pagesetting('footer-widget-links')))
            @foreach (pagesetting('footer-widget-links') as $link)
                @php
                    $label = gv($link, 'footer-widget-label');
                    $url = gv($link, 'footer-widget-url') ?: '#';
                @endphp
                @if ($label)
                    <li>
                        <a href="{{ $url }}" {{ gv($link, 'footer-widget-open-url') == 'new_tab' ? 'target="_blank" rel="noopener"' : '' }}>
                            {{ siteNavLabel($label) }}
                        </a>
                    </li>
                @endif
            @endforeach
        @endif
    </ul>
</div>
