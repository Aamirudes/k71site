<x-layouts.public
    :title="($vendor?->shop_name ?? 'Theme Preview') . ' · Preview'"
    :fullWidth="true"
    :hideMainHeader="true"
    :hideFooter="true"
>
    @include($themeView, [
        'vendor' => $vendor,
        'config' => $config,
        'products' => $products ?? collect(),
        'vendorCategories' => $vendorCategories ?? collect(),
        'forceDemo' => $forceDemo ?? true,
    ])

    @include('storefront.sections.cart_popup')

    @if(!empty($themeId))
        <div id="k71-preview-pill"
             style="position:fixed;bottom:16px;right:16px;z-index:9999;display:inline-flex;align-items:center;gap:6px;padding:6px;border-radius:999px;background:rgba(15,23,42,.92);color:#fff;font-family:Inter,system-ui,sans-serif;font-size:11px;font-weight:700;box-shadow:0 12px 30px rgba(0,0,0,.35);backdrop-filter:blur(10px);">
            <span style="padding:0 10px;opacity:.9;">Preview: {{ strtoupper($themeId) }}</span>
            <a href="{{ route('vendor.themes.preview_frame', ['themeId' => $themeId, 'mode' => ($previewMode ?? 'live') === 'demo' ? 'live' : 'demo']) }}"
               style="padding:6px 10px;border-radius:999px;background:rgba(255,255,255,.14);color:#fff;text-decoration:none;">
                {{ ($previewMode ?? 'live') === 'demo' ? 'My Products' : 'Demo View' }}
            </a>
            <a href="{{ route('vendor.themes.customize', $themeId) }}"
               style="padding:6px 10px;border-radius:999px;background:#fff;color:#0f172a;text-decoration:none;">
                Customize
            </a>
            <button type="button" onclick="document.getElementById('k71-preview-pill').remove();"
                    style="background:transparent;border:0;color:rgba(255,255,255,.7);padding:0 8px;cursor:pointer;font-size:13px;" aria-label="Hide preview bar">✕</button>
        </div>
    @endif
</x-layouts.public>
