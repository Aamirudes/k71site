@php
    $palette = array_merge($manifest['palette'], $themeConfig['palette'] ?? []);
    $typo = array_merge($manifest['typography'], $themeConfig['typography'] ?? []);
    $motion = $manifest['motion'];
    $layout = $manifest['layout'];
    $motionIntensity = $themeConfig['motion']['intensity'] ?? 'normal';
    $pageArchitecture = $layout['page_architecture'] ?? 'editorial-runway';
    $choreography = $motion['choreography'] ?? 'quiet-editorial';
    $depth3d = $motion['depth_3d'] ?? 'none';

    $headingFont = $typo['heading_font'] ?? 'Playfair Display';
    $bodyFont = $typo['body_font'] ?? 'Inter';
    $googleFontsParam = urlencode($headingFont) . ':ital,wght@0,400;0,500;0,600;0,700;0,800;1,400';
    if ($bodyFont !== $headingFont) {
        $googleFontsParam .= '&family=' . urlencode($bodyFont) . ':wght@400;500;600;700';
    }
    $storeName = $storeName ?? ($vendor->shop_name ?? 'K71 Store');
    $pageTitle = ($pageTitle ?? null) ? ($pageTitle . ' · ' . $storeName) : $storeName;
    $isDark = !empty($palette['is_dark']);

    $cartCount = 0;
    $cartDrawerItems = collect();
    $cartSubtotalPaise = 0;
    try {
        $activeCart = auth()->check()
            ? \App\Models\Cart::where('user_id', auth()->id())->first()
            : \App\Models\Cart::where('session_id', session()->getId())->first();
        if ($activeCart) {
            $cartDrawerItems = $activeCart->items()
                ->with(['product.images', 'variant'])
                ->latest('id')
                ->take(20)
                ->get();
            $cartCount = (int) $cartDrawerItems->sum('quantity');
            $cartSubtotalPaise = (int) $cartDrawerItems->sum(function ($ci) {
                $unit = (int) ($ci->price_at_add ?: ($ci->variant?->price_override ?: ($ci->product?->base_price ?? 0)));
                return $unit * max(1, (int) $ci->quantity);
            });
        }
    } catch (\Throwable $e) {
        $cartCount = 0;
        $cartDrawerItems = collect();
        $cartSubtotalPaise = 0;
    }

    $storeHomeUrl = $storeHomeUrl ?? (!empty($previewFrameBaseUrl)
        ? ($previewFrameBaseUrl . (str_contains($previewFrameBaseUrl, '?') ? '&' : '?') . 'page=home')
        : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));

    $storeCollectionUrl = $storeCollectionUrl ?? (!empty($previewFrameBaseUrl)
        ? ($previewFrameBaseUrl . (str_contains($previewFrameBaseUrl, '?') ? '&' : '?') . 'page=collection')
        : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));

    $themeId = $manifest['id'];
    $bespokeHeader = 'storefront.themes.bespoke.' . $themeId . '.header';
    $bespokeFooter = 'storefront.themes.bespoke.' . $themeId . '.footer';
    $isLeftRailTheme = in_array($themeId, ['atelier-blanc', 'sole-archive', 'artifact', 'heritage-house'], true);
    $hasMobileBottomDock = in_array($themeId, ['obsidian', 'future-form', 'neo-commerce', 'the-drop', 'daily-ritual', 'soft-form', 'fresh-market'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ $isDark ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(!empty($isPreview) || !empty($isCataloguePreview))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) ($metaDescription ?? $vendor->description ?? $storeName)), 160) }}">
    @if(!empty($canonicalUrl) && empty($isPreview) && empty($isCataloguePreview))
        <link rel="canonical" href="{{ $canonicalUrl }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family={{ $googleFontsParam }}&display=swap" rel="stylesheet">

    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @vite(['resources/css/app.css', 'resources/js/k71-theme-motion.js', 'resources/js/k71-bespoke-stage.js'])
    <link rel="stylesheet" href="{{ asset('css/k71-theme-engine.css') }}?v={{ @filemtime(public_path('css/k71-theme-engine.css')) ?: '6.0.0' }}">
    <link rel="stylesheet" href="{{ asset('css/themes/' . $themeId . '.css') }}?v={{ @filemtime(public_path('css/themes/' . $themeId . '.css')) ?: '6.0.0' }}">
</head>
<body class="m-0 p-0 antialiased">
<div class="k71-sf-theme flex flex-col min-h-screen {{ $hasMobileBottomDock ? 'pb-16 lg:pb-0' : '' }}"
     data-k71-theme="{{ $themeId }}"
     data-k71-architecture="{{ $pageArchitecture }}"
     data-structural-variant="{{ $layout['structural_variant'] ?? 'A' }}"
     data-k71-category="{{ $manifest['category'] ?? 'general' }}"
     data-k71-header="{{ $layout['header_template'] ?? 'bespoke' }}"
     data-k71-hero="{{ $layout['hero_template'] ?? 'bespoke' }}"
     data-k71-card="{{ $layout['card_template'] ?? 'bespoke' }}"
     data-k71-pdp="{{ $layout['pdp_architecture'] ?? ($layout['pdp_template'] ?? 'editorial-fullbleed') }}"
     data-label-style="{{ $typo['label_style'] ?? 'clean' }}"
     data-motion-profile="{{ $motion['profile'] ?? 'quiet-gallery' }}"
     data-motion-choreography="{{ $choreography }}"
     data-depth-3d="{{ $depth3d }}"
     data-motion-intensity="{{ $motionIntensity }}"
     data-motion-stagger="{{ $motion['stagger_ms'] ?? 45 }}"
     data-enable-parallax="{{ !empty($motion['enable_parallax']) ? 'true' : 'false' }}"
     style="
        --t-bg: {{ $palette['bg'] }};
        --t-surface: {{ $palette['surface'] }};
        --t-surface-alt: {{ $palette['surface_alt'] }};
        --t-text: {{ $palette['text'] }};
        --t-muted: {{ $palette['muted'] }};
        --t-accent: {{ $palette['accent'] }};
        --t-accent-contrast: {{ $palette['accent_contrast'] }};
        --t-border: {{ $palette['border'] }};
        --t-radius: {{ $layout['radius'] ?? '8px' }};
        --t-font-heading: '{{ $headingFont }}', Georgia, serif;
        --t-font-body: '{{ $bodyFont }}', system-ui, -apple-system, sans-serif;
        --t-heading-weight: {{ $typo['heading_weight'] ?? '600' }};
        --t-heading-tracking: {{ $typo['heading_tracking'] ?? '-0.02em' }};
        --t-motion-duration: {{ (int) ($motion['duration_ms'] ?? 480) }}ms;
        --t-motion-ease: {{ $motion['easing'] ?? 'cubic-bezier(0.22, 1, 0.36, 1)' }};
     ">
    <div id="k71-scroll-progress" aria-hidden="true"></div>

    @if(!empty($isCataloguePreview) || !empty($isPreview))
        <div class="w-full px-4 py-1.5 text-[11px] font-mono flex items-center justify-between gap-2 z-50"
             style="background-color: var(--t-text); color: var(--t-bg);">
            <span>PREVIEW — NOT LIVE · {{ strtoupper($manifest['name']) }} ({{ $vendor->shop_name }})</span>
            <span class="opacity-75 hidden sm:inline">Draft preview only</span>
        </div>
    @endif

    @if($isLeftRailTheme)
        <div class="flex flex-1 min-h-screen w-full flex-col lg:flex-row">
            @include($bespokeHeader)
            <div class="flex-1 min-w-0 flex flex-col">
                <main id="main-content" class="flex-1 w-full">
                    @yield('theme_content')
                </main>
                @include($bespokeFooter)
            </div>
        </div>
    @else
        @include($bespokeHeader)

        <main id="main-content" class="flex-1 w-full">
            @yield('theme_content')
        </main>

        @include($bespokeFooter)
    @endif

    @if($hasMobileBottomDock)
        <nav aria-label="Mobile quick dock"
             class="lg:hidden fixed bottom-0 inset-x-0 z-40 px-3 py-2 flex items-center justify-around gap-2 k71-safe-bottom"
             style="background-color: color-mix(in srgb, var(--t-surface) 92%, transparent); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); border-top: 1px solid var(--t-border);">
            <a href="{{ $storeHomeUrl }}" class="flex flex-col items-center gap-0.5 text-[10px] font-semibold py-1 px-3" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'grid', 'class' => 'w-4 h-4'])
                <span>Home</span>
            </a>
            <a href="{{ $storeCollectionUrl }}" class="flex flex-col items-center gap-0.5 text-[10px] font-semibold py-1 px-3" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'layers', 'class' => 'w-4 h-4'])
                <span>Shop</span>
            </a>
            <button type="button" data-k71-open="k71-search-modal" class="flex flex-col items-center gap-0.5 text-[10px] font-semibold py-1 px-3 cursor-pointer" style="color: var(--t-text);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-4 h-4'])
                <span>Search</span>
            </button>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="flex flex-col items-center gap-0.5 text-[10px] font-bold py-1 px-3 rounded-full" style="background-color: var(--t-accent); color: var(--t-accent-contrast);">
                @include('storefront.themes.partials.icon', ['name' => 'bag', 'class' => 'w-4 h-4'])
                <span>Bag (<span data-k71-cart-count>{{ $cartCount }}</span>)</span>
            </a>
        </nav>
    @endif

    @include('storefront.themes.partials.overlays')
</div>
</body>
</html>

