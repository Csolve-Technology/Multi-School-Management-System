<div class="footer-item">
    <h5>{{ pagesetting('footer-widget-heading') }}</h5>
    <ul class="footer-item-links">
        @if (!empty(pagesetting('footer-widget-links')))
            @foreach (pagesetting('footer-widget-links') as $link)
                <li>
                    <a href="{{ gv($link, 'footer-widget-url') }}" {{ gv($link, 'footer-widget-open-url') == 'new_tab' ? 'target="_blank"' : '' }}>{{ gv($link, 'footer-widget-label') }}</a>
                </li>
            @endforeach
        @endif
    </ul>
</div>
