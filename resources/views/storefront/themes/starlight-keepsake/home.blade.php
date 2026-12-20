@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('starlight-keepsake', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Starlight Keepsake');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
    $cats = collect($catalog)->pluck('category')->filter()->unique()->take(6)->values()->all();
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/starlight-keepsake/css/starlight-keepsake.css') }}?v=2">
<div class="t-starlight-keepsake" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="lantern"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer" style="padding:0 12px;">
        <header class="k3d-header sk-hdr">
            <a href="{{ $storeUrl }}" class="sk-brand">✦ {{ $brandName }}</a>
            <input type="search" id="k3d-search" style="background:#0A1024;border:1px solid var(--k-line);color:#fff;border-radius:999px;padding:6px 14px;font-size:12px;width:36%;" placeholder="Search gifts…" aria-label="Search">
            <button type="button" class="sk-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <section class="sk-hero">
            <span style="font-size:11px;letter-spacing:.3em;color:var(--k-accent);text-transform:uppercase;">{{ $s['eyebrow'] }}</span>
            <h1 class="sk-h1">{{ $s['hero_headline'] }}</h1>
            <p style="max-width:480px;color:var(--k-muted);font-size:15px;line-height:1.7;margin:0 0 28px;">{{ $s['hero_subtitle'] }}</p>
            <a href="#k3d-catalog" class="sk-bag" style="padding:14px 32px;font-size:12px;">{{ $s['hero_cta'] }} ✦</a>
        </section>
        <section class="sk-masonry" id="k3d-catalog">
            @foreach($catalog as $item)
                <article class="sk-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="sk-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else✦@endif</a>
                    <div class="sk-body">
                        <span style="font-size:10px;color:var(--k-accent);letter-spacing:.18em;text-transform:uppercase;">{{ $item['category'] }}</span>
                        <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:21px;">{{ $item['title'] }}</a>
                        <div style="font-size:15px;font-weight:700;">{{ $item['price_formatted'] }}</div>
                        <button type="button" class="sk-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Gift This</button>
                    </div>
                </article>
            @endforeach
        </section>
        <footer class="sk-footer">✦ © {{ date('Y') }} {{ $brandName }} · Keepsakes Crafted for Forever</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>