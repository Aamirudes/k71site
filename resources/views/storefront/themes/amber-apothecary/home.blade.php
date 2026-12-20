@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('amber-apothecary', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Amber Apothecary');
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
<link href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=IBM+Plex+Mono:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/amber-apothecary/css/amber-apothecary.css') }}?v=2">
<div class="t-amber-apothecary" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="apothecary"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <div class="aa-top">№ 047 · Botanical Dispensary · Small-Batch Formulations</div>
        <header class="k3d-header aa-hdr">
            <div class="aa-hdr-in">
                <a href="{{ $storeUrl }}" class="aa-brand">{{ $brandName }}</a>
                <button type="button" class="aa-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">PARCEL [<span data-k3d-bag>{{ $bagCount }}</span>]</button>
            </div>
        </header>
        <section class="aa-hero">
            <div class="aa-ledger">
                <div style="font-size:10px;letter-spacing:.2em;color:var(--k-accent);border-bottom:1px solid var(--k-line);padding-bottom:8px;">LEDGER ENTRY · {{ strtoupper($s['eyebrow']) }}</div>
                <h1 class="aa-h1">{{ $s['hero_headline'] }}</h1>
                <p style="font-size:12px;line-height:1.8;color:var(--k-muted);margin:0 0 20px;">{{ $s['hero_subtitle'] }}</p>
                <a href="#k3d-catalog" class="aa-bag" style="display:inline-flex;padding:12px 24px;">{{ strtoupper($s['hero_cta']) }}</a>
            </div>
            <div style="aspect-ratio:4/4;border:1px solid var(--k-accent);background:transparent;overflow:hidden;">@if(!empty($heroImg))<img src="{{ $heroImg }}" style="width:100%;height:100%;object-fit:cover;" alt="{{ $brandName }}">@endif</div>
        </section>
        <div id="k3d-catalog" style="max-width:1300px;margin:0 auto;padding:12px 20px 0;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <strong style="font-size:11px;letter-spacing:.2em;color:var(--k-accent);">DISPENSARY INDEX ({{ count($catalog) }})</strong>
            <input type="search" id="k3d-search" style="background:#FBF8F2;border:1px solid var(--k-accent);padding:8px 14px;font-size:12px;" placeholder="Lookup formula…" aria-label="Search">
        </div>
        <section class="aa-grid">
            @foreach($catalog as $i => $item)
                <article class="aa-label" data-k3d-card data-title="{{ $item['title'] }}">
                    <div style="display:flex;justify-content:space-between;font-size:9px;color:var(--k-accent);border-bottom:1px dashed var(--k-line);padding-bottom:5px;"><span>BATCH-{{ sprintf('%02d',$i+1) }}</span><span>{{ strtoupper($item['category']) }}</span></div>
                    <a href="{{ $item['url'] }}" class="aa-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else№{{ $i+1 }}@endif</a>
                    <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:17px;line-height:1.25;">{{ $item['title'] }}</a>
                    <div style="font-size:13px;font-weight:700;color:var(--k-accent);">{{ $item['price_formatted'] }}</div>
                    <button type="button" class="aa-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Dispense</button>
                </article>
            @endforeach
        </section>
        <footer class="aa-footer">© {{ date('Y') }} {{ $brandName }} · Botanical Apothecary Ledger</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>