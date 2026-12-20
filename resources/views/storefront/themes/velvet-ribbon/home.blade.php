@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('velvet-ribbon', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Velvet Ribbon');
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
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,700;1,500&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/velvet-ribbon/css/velvet-ribbon.css') }}?v=2">
<div class="t-velvet-ribbon" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="ribbonbox"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <div class="vr-bar">Complimentary Satin Wrapping &amp; Handwritten Note</div>
        <header class="k3d-header vr-hdr">
            <div class="vr-hdr-in">
                <a href="#k3d-catalog" style="font-size:10px;letter-spacing:.22em;text-transform:uppercase;color:var(--k-muted);">Hampers</a>
                <a href="{{ $storeUrl }}" class="vr-brand">{{ $brandName }}</a>
                <button type="button" class="vr-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Gift Bag · <span data-k3d-bag>{{ $bagCount }}</span></button>
            </div>
        </header>
        <section class="vr-hero">
            <div>
                <span style="font-size:10px;letter-spacing:.3em;color:var(--k-accent);text-transform:uppercase;">{{ $s['eyebrow'] }}</span>
                <h1 class="vr-h1">{{ $s['hero_headline'] }}</h1>
                <p style="font-size:14px;line-height:1.8;color:var(--k-muted);max-width:440px;margin:0 0 26px;">{{ $s['hero_subtitle'] }}</p>
                <a href="#k3d-catalog" class="vr-atc" style="display:inline-flex;padding:14px 32px;">{{ $s['hero_cta'] }}</a>
            </div>
            <div class="vr-oval"><div class="vr-oval-in">@if(!empty($heroImg))<img src="{{ $heroImg }}" alt="{{ $brandName }}">@else<span style="font-family:var(--k-hfont);font-size:72px;color:var(--k-accent);font-style:italic;">{{ substr($brandName,0,1) }}</span>@endif</div></div>
        </section>
        <div class="vr-div" id="k3d-catalog">─── ◆ ───</div>
        <div style="max-width:1240px;margin:0 auto 22px;padding:0 20px;display:flex;justify-content:center;">
            <input type="search" id="k3d-search" style="background:#2B151D;border:1px solid var(--k-line);color:#fff;padding:9px 18px;border-radius:999px;font-size:12px;width:260px;text-align:center;" placeholder="Search gift boxes…" aria-label="Search">
        </div>
        <section class="vr-grid">
            @foreach($catalog as $item)
                <article class="vr-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="vr-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else◆@endif</a>
                    <span style="font-size:10px;letter-spacing:.2em;color:var(--k-muted);text-transform:uppercase;">{{ $item['category'] }}</span>
                    <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:22px;font-style:italic;">{{ $item['title'] }}</a>
                    <div style="color:var(--k-accent);font-size:14px;font-weight:600;">{{ $item['price_formatted'] }}</div>
                    <button type="button" class="vr-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Wrap &amp; Add</button>
                </article>
            @endforeach
        </section>
        <footer class="vr-footer">◆ {{ strtoupper($brandName) }} · © {{ date('Y') }} ◆</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>