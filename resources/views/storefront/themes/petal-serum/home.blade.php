@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('petal-serum', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Petal Serum');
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
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/petal-serum/css/petal-serum.css') }}?v=2">
<div class="t-petal-serum" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="droplets"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <div class="ps-ribbon">Botanical Skincare · Dermatologically Tested · Fragrance-Free</div>
        <div style="padding:0 12px;">
            <header class="k3d-header ps-hdr">
                <a href="{{ $storeUrl }}" class="ps-brand">{{ $brandName }}</a>
                <button type="button" class="ps-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </header>
        </div>
        <section class="ps-hero">
            <div>
                <span style="font-size:11px;letter-spacing:.2em;color:var(--k-accent);font-weight:700;text-transform:uppercase;">{{ $s['eyebrow'] }}</span>
                <h1 class="ps-h1">{{ $s['hero_headline'] }}</h1>
                <p style="font-size:15px;line-height:1.75;color:var(--k-muted);max-width:430px;margin:0 0 26px;">{{ $s['hero_subtitle'] }}</p>
                <a href="#k3d-catalog" class="ps-bag" style="display:inline-flex;padding:14px 30px;font-size:12px;">{{ $s['hero_cta'] }} →</a>
            </div>
            <div class="ps-pill-img">@if(!empty($heroImg))<img src="{{ $heroImg }}" alt="{{ $brandName }}">@endif</div>
        </section>
        <div class="ps-chips" id="k3d-catalog">
            <div style="display:flex;flex-wrap:wrap;gap:8px;">@foreach($cats as $c)<span class="ps-chip">{{ $c }}</span>@endforeach</div>
            <input type="search" id="k3d-search" style="background:#fff;border:1px solid var(--k-line);border-radius:999px;padding:8px 16px;font-size:13px;" placeholder="Find your serum…" aria-label="Search">
        </div>
        <section class="ps-grid">
            @foreach($catalog as $item)
                <article class="ps-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="ps-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ substr($item['title'],0,1) }}@endif</a>
                    <div class="ps-cbody">
                        <span style="font-size:10px;color:var(--k-accent);letter-spacing:.16em;text-transform:uppercase;font-weight:700;">{{ $item['category'] }}</span>
                        <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:21px;">{{ $item['title'] }}</a>
                        <div style="font-size:14px;font-weight:700;margin-bottom:8px;">{{ $item['price_formatted'] }}</div>
                        <button type="button" class="ps-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Add to Routine</button>
                    </div>
                </article>
            @endforeach
        </section>
        <section class="ps-ritual">
            <div class="ps-step"><strong style="color:var(--k-accent);font-size:11px;letter-spacing:.2em;">STEP 01</strong><div style="font-family:var(--k-hfont);font-size:22px;margin:6px 0;">Cleanse</div><p style="margin:0;font-size:13px;color:var(--k-muted);">Gently lift impurities without stripping barrier lipids.</p></div>
            <div class="ps-step"><strong style="color:var(--k-accent);font-size:11px;letter-spacing:.2em;">STEP 02</strong><div style="font-family:var(--k-hfont);font-size:22px;margin:6px 0;">Treat</div><p style="margin:0;font-size:13px;color:var(--k-muted);">Press botanical drops onto damp morning skin.</p></div>
            <div class="ps-step"><strong style="color:var(--k-accent);font-size:11px;letter-spacing:.2em;">STEP 03</strong><div style="font-family:var(--k-hfont);font-size:22px;margin:6px 0;">Seal</div><p style="margin:0;font-size:13px;color:var(--k-muted);">Lock in lasting hydration for luminous stillness.</p></div>
        </section>
        <footer class="ps-footer">© {{ date('Y') }} {{ $brandName }} · Gentle Botanical Rituals</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>