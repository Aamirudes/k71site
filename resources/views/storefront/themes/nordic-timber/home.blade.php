@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('nordic-timber', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Nordic Timber');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/nordic-timber/css/nordic-timber.css') }}?v=2">
<div class="t-nordic-timber" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="slats"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header nt-hdr">
            <a href="#k3d-catalog" style="font-size:12px;color:var(--k-muted);">Living</a>
            <a href="{{ $storeUrl }}" class="nt-brand">{{ $brandName }}</a>
            <button type="button" class="nt-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <section class="nt-hero">
            <div class="nt-pano">
                @if(!empty($heroImg))<img src="{{ $heroImg }}" alt="{{ $brandName }}">@endif
                <div class="nt-pano-cap">
                    <h1 style="font-family:var(--k-hfont);font-size:clamp(34px,6vw,64px);font-weight:400;margin:0 0 8px;">{{ $s['hero_headline'] }}</h1>
                    <p style="margin:0 0 18px;max-width:480px;font-size:14px;opacity:.9;">{{ $s['hero_subtitle'] }}</p>
                    <a href="#k3d-catalog" style="display:inline-flex;background:#F6F3EE;color:#2A2723;padding:11px 24px;border-radius:999px;font-size:12px;font-weight:600;">{{ $s['hero_cta'] }}</a>
                </div>
            </div>
        </section>
        <div id="k3d-catalog" style="max-width:1320px;margin:0 auto 12px;padding:0 24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <h2 style="font-family:var(--k-hfont);font-size:28px;font-weight:400;margin:0;">Quiet Timber Objects</h2>
            <input type="search" id="k3d-search" style="background:transparent;border:0;border-bottom:1px solid var(--k-line);padding:6px 4px;font-size:13px;" placeholder="Search pieces…" aria-label="Search">
        </div>
        <section class="nt-grid">
            @foreach($catalog as $item)
                <article class="nt-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="nt-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ substr($item['title'],0,1) }}@endif</a>
                    <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:19px;">{{ $item['title'] }}</a>
                    <span style="font-size:13px;color:var(--k-muted);">{{ $item['price_formatted'] }}</span>
                    <button type="button" class="nt-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Add to Home</button>
                </article>
            @endforeach
        </section>
        <footer class="nt-footer"><span>© {{ date('Y') }} {{ $brandName }}</span><span>FSC Solid Oak &amp; Natural Linen</span></footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>