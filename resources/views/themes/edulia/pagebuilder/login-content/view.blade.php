@php
    $brand = pagesetting('login_brand_name') ?: (function_exists('cityBrand') ? cityBrand('name', 'City Education Office') : 'City Education Office');
    $title = pagesetting('login_page_title') ?: __('auth.login');
    $subtitle = pagesetting('login_subtitle');
    $button = pagesetting('login_button_text') ?: 'Sign In';
    $logo = null;
    if (pagesetting('login_logo') && function_exists('pbMediaUrl')) {
        $logo = pbMediaUrl(pagesetting('login_logo'));
    } elseif (pagesetting('login_logo') && !empty(pagesetting('login_logo')[0]['thumbnail'])) {
        $logo = pagesetting('login_logo')[0]['thumbnail'];
    }
@endphp
<div class="aio-login-cms-preview" style="max-width:420px;margin:24px auto;padding:28px 24px;border:1px solid #e5e7eb;border-radius:16px;background:#fff;text-align:center;">
    @if($logo)
        <img src="{{ $logo }}" alt="{{ $brand }}" style="width:72px;height:72px;border-radius:50%;object-fit:cover;margin-bottom:10px;">
    @endif
    <p style="margin:0 0 8px;font-weight:700;color:#193b88;">{{ $brand }}</p>
    <h4 style="margin:0 0 8px;font-weight:700;color:#193b88;">{{ $title }}</h4>
    @if($subtitle)
        <p style="margin:0 0 16px;color:#64748b;font-size:0.9rem;">{{ $subtitle }}</p>
    @endif
    <div style="height:40px;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:10px;background:#f8fafc;"></div>
    <div style="height:40px;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:14px;background:#f8fafc;"></div>
    <div style="height:42px;border-radius:999px;background:#2865af;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;">
        {{ $button }}
    </div>
</div>
