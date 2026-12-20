@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('lumiere-facets', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Lumiere Facets');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/lumiere-facets/css/lumiere-facets.css') }}?v=2">
<div class="t-lumiere-facets" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="diamond"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header lf-hdr">
            <div class="lf-hdr-in">
                <a href="#k3d-catalog" style="justify-self:start;font-size:10px;letter-spacing:.22em;text-transform:uppercase;color:var(--k-muted);">Salon</a>
                <a href="{{ $storeUrl }}" class="lf-brand">{{ $brandName }}</a>
                <button type="button" class="lf-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag ({{ $bagCount }})</button>
            </div>
        </header>
        <section class="lf-hero">
            <span style="font-size:10px;letter-spacing:.34em;color:var(--k-muted);text-transform:uppercase;">{{ $s['eyebrow'] }}</span>
            <h1 class="lf-h1">{{ $s['hero_headline'] }}</h1>
            <a href="#k3d-catalog" style="border:1px solid var(--k-line);padding:12px 34px;font-size:11px;letter-spacing:.24em;text-transform:uppercase;">{{ $s['hero_cta'] }}</a>
            <div class="lf-diamond" aria-hidden="true"></div>
        </section>
        <section class="lf-grid" id="k3d-catalog">
            @foreach($catalog as $item)
                <article class="lf-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="lf-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else ◇ @endif</a>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;">
                        <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:24px;">{{ $item['title'] }}</a>
                        <span style="font-size:14px;color:var(--k-muted);">{{ $item['price_formatted'] }}</span>
                    </div>
                    <button type="button" class="lf-bag" style="margin-top:8px;border-bottom:1px solid var(--k-line);padding-bottom:3px;" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Reserve Piece</button>
                </article>
            @endforeach
        </section>
        <section class="lf-cert"><div>GIA CERTIFIED</div><div>ETHICALLY SOURCED</div><div>ATELIER MADE</div></section>
        <footer class="lf-footer">© {{ date('Y') }} {{ strtoupper($brandName) }} · FINE JEWELRY SALON</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>