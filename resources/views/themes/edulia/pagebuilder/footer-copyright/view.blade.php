@php
    $copy = pagesetting('footer-copy-right-text');
    if (!$copy) {
        $year = date('Y');
        $brandName = function_exists('headerCmsBrand')
            ? headerCmsBrand()['name']
            : cityBrand('name', 'Mechara-Micheta City Education Office');
        $copy = '© ' . $year . ' ' . $brandName . '. All rights reserved.';
    }
@endphp
<div class="footer_copyright aio-footer-copy">
    <div class="container">
        <div class="row align-items-center gy-2">
            <div class="col-md-8">
                <div class="footer_copyright_inner">
                    {{ $copy }}
                </div>
            </div>
            <div class="col-md-4">
                <nav class="aio-footer-social" aria-label="{{ __('Social media') }}">
                    <ul class="footer_copyright_social">
                        @if (!empty(pagesetting('footer-social-icons')))
                            @foreach (pagesetting('footer-social-icons') as $socialIcon)
                                @php
                                    $socialUrl = gv($socialIcon, 'footer-social-icon-url');
                                    $socialClass = gv($socialIcon, 'footer-social-icon-class');
                                @endphp
                                @if ($socialUrl && $socialClass)
                                    <li class="footer_copyright_social_list">
                                        <a href="{{ $socialUrl }}" target="_blank" rel="noopener" class="footer_copyright_social_list_link" aria-label="{{ gv($socialIcon, 'footer-social-label') ?: 'Social' }}">
                                            <i class="{{ $socialClass }}"></i>
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        @endif
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>
