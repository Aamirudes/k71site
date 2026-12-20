@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('chrome-garage', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Chrome Garage');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $second = $catalog[1] ?? null;
    $third = $catalog[2] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
    $cats = collect($catalog)->pluck('category')->filter()->unique()->take(6)->values()->all();
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/chrome-garage/css/chrome-garage.css') }}?v=2">
<div class="t-chrome-garage" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="chromehorizon"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header cg-hdr">
            <div class="cg-hdr-in">
                <a href="{{ $storeUrl }}" class="cg-brand">{{ $brandName }}</a>
                <button type="button" class="cg-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Shop Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </div>
        </header>
        <section class="cg-hero">
            <span style="font-size:11px;letter-spacing:.34em;color:var(--k-accent);text-transform:uppercase;">{{ $s['eyebrow'] }}</span>
            <h1 class="cg-h1">{{ $s['hero_headline'] }}</h1>
            <div class="cg-stamps"><span>CUSTOM BUILT</span><span>◆</span><span>BRASS &amp; STEEL</span><span>◆</span><span>SMALL BATCH</span></div>
            <a href="#k3d-catalog" class="cg-cta">{{ $s['hero_cta'] }}</a>
        </section>
        <section class="cg-splits" id="k3d-catalog">
            @foreach(array_slice($catalog, 0, 2) as $si => $sitem)
                <article class="cg-split {{ $si===1?'is-flip':'' }}" data-k3d-card data-title="{{ $sitem['title'] }}">
                    <a href="{{ $sitem['url'] }}" class="cg-split-img">@if(!empty($sitem['image']))<img src="{{ $sitem['image'] }}" alt="{{ $sitem['title'] }}">@else{{ sprintf('%02d',$si+1) }}@endif</a>
                    <div class="cg-split-body">
                        <span style="font-size:11px;color:var(--k-accent);letter-spacing:.22em;text-transform:uppercase;">FEATURED BUILD · {{ $sitem['category'] }}</span>
                        <a href="{{ $sitem['url'] }}" style="font-family:var(--k-hfont);font-size:36px;text-transform:uppercase;line-height:1;">{{ $sitem['title'] }}</a>
                        <div style="font-size:22px;font-weight:700;color:var(--k-accent);">{{ $sitem['price_formatted'] }}</div>
                        <button type="button" class="cg-cta" style="align-self:flex-start;" data-k3d-atc data-demo="{{ $sitem['is_demo']?'1':'0' }}" data-product-id="{{ $sitem['numeric_id']??'' }}" data-variant-id="{{ $sitem['variant_id']??'' }}">Claim Build</button>
                    </div>
                </article>
            @endforeach
        </section>
        <div style="max-width:1240px;margin:0 auto;padding:0 20px 14px;display:flex;justify-content:flex-end;">
            <input type="search" id="k3d-search" style="background:#1B1915;border:1px solid var(--k-line);color:#fff;padding:9px 14px;font-size:13px;" placeholder="Search workshop…" aria-label="Search">
        </div>
        <section class="cg-shelf">
            @foreach(array_slice($catalog, 2) as $item)
                <article class="cg-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="cg-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ substr($item['title'],0,1) }}@endif</a>
                    <span style="font-size:10px;color:var(--k-muted);letter-spacing:.18em;text-transform:uppercase;">{{ $item['category'] }}</span>
                    <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:22px;text-transform:uppercase;">{{ $item['title'] }}</a>
                    <div style="font-size:16px;font-weight:700;color:var(--k-accent);">{{ $item['price_formatted'] }}</div>
                    <button type="button" class="cg-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Add to Crate</button>
                </article>
            @endforeach
        </section>
        <footer class="cg-footer">© {{ date('Y') }} {{ strtoupper($brandName) }} · CUSTOM GARAGE</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>