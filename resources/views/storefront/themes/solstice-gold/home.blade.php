@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('solstice-gold', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Solstice Gold');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Italiana&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/solstice-gold/css/solstice-gold.css') }}?v=2">
<div class="t-solstice-gold" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="solstice"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header sg-hdr">
            <a href="{{ $storeUrl }}" class="sg-brand">{{ $brandName }}</a>
            <button type="button" class="sg-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <section class="sg-hero">
            <span style="font-size:11px;letter-spacing:.3em;color:var(--k-accent);text-transform:uppercase;">{{ $s['eyebrow'] }}</span>
            <h1 class="sg-h1">{{ $s['hero_headline'] }}</h1>
            <a href="#k3d-catalog" class="sg-bag" style="display:inline-flex;padding:14px 34px;font-size:12px;">{{ $s['hero_cta'] }}</a>
        </section>
        <section class="sg-grid" id="k3d-catalog">
            @foreach($catalog as $item)
                <article class="sg-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="sg-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else☀@endif</a>
                    <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:26px;">{{ $item['title'] }}</a>
                    <div style="font-size:15px;color:var(--k-accent);font-weight:600;">{{ $item['price_formatted'] }}</div>
                    <button type="button" class="sg-bag" style="width:100%;" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Acquire</button>
                </article>
            @endforeach
        </section>
        <footer class="sg-footer">☀ © {{ date('Y') }} {{ strtoupper($brandName) }} · HIGH GOLD ATELIER</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>