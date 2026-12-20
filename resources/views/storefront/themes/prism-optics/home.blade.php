@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('prism-optics', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Prism Optics');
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
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/prism-optics/css/prism-optics.css') }}?v=2">
<div class="t-prism-optics" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="prism"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header po-hdr">
            <div class="po-hdr-in">
                <a href="{{ $storeUrl }}" class="po-brand">◈ {{ $brandName }}</a>
                <button type="button" class="po-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </div>
        </header>
        <section class="po-hero">
            <span class="po-reticle">OPTICAL LAB · {{ strtoupper($s['eyebrow']) }}</span>
            <h1 class="po-h1">{{ $s['hero_headline'] }}</h1>
            <p style="max-width:520px;margin:0 auto 26px;color:var(--k-muted);font-size:15px;line-height:1.65;">{{ $s['hero_subtitle'] }}</p>
            <a href="#k3d-catalog" style="display:inline-flex;background:var(--k-accent);color:#fff;padding:13px 28px;border-radius:6px;font-weight:700;font-size:13px;">{{ $s['hero_cta'] }} →</a>
        </section>
        <div class="po-util" id="k3d-catalog">
            <div class="po-util-in">
                <span style="font-family:'IBM Plex Mono',monospace;font-size:12px;color:var(--k-muted);">INDEX: {{ count($catalog) }} INSTRUMENTS</span>
                <input type="search" id="k3d-search" class="po-search" placeholder="Search lenses &amp; optics…" aria-label="Search optics">
            </div>
        </div>
        <section class="po-grid-sec">
            <div class="po-grid">
                @foreach($catalog as $i => $item)
                    <article class="po-card" data-k3d-card data-title="{{ $item['title'] }}">
                        <a href="{{ $item['url'] }}" class="po-media">
                            @if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else OPT-{{ sprintf('%02d',$i+1) }}@endif
                            <span class="po-badge">OPT-{{ sprintf('%02d',$i+1) }}</span>
                        </a>
                        <span style="font-size:10px;color:var(--k-accent);font-family:'IBM Plex Mono',monospace;text-transform:uppercase;">{{ $item['category'] }}</span>
                        <a href="{{ $item['url'] }}" style="font-weight:700;font-size:15px;line-height:1.25;">{{ $item['title'] }}</a>
                        <div style="font-family:'IBM Plex Mono',monospace;font-size:14px;font-weight:600;">{{ $item['price_formatted'] }}</div>
                        <button type="button" class="po-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Add to Bag</button>
                    </article>
                @endforeach
            </div>
        </section>
        <footer class="po-footer">© {{ date('Y') }} {{ $brandName }} · Precision Optical Instruments</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>