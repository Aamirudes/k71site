@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('chronos-tourbillon', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Chronos Tourbillon');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/chronos-tourbillon/css/chronos-tourbillon.css') }}?v=2">
<div class="t-chronos-tourbillon" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="tourbillon"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header ct-hdr">
            <div class="ct-hdr-in">
                <a href="#k3d-catalog" style="justify-self:start;font-size:10px;letter-spacing:.22em;color:var(--k-muted);">TIMEPIECES</a>
                <a href="{{ $storeUrl }}" class="ct-crest"><small>XII</small>{{ $brandName }}</a>
                <button type="button" class="ct-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">VAULT ({{ $bagCount }})</button>
            </div>
        </header>
        <section class="ct-hero">
            <span style="font-size:10px;letter-spacing:.34em;color:var(--k-accent);">{{ strtoupper($s['eyebrow']) }}</span>
            <h1 class="ct-h1">{{ $s['hero_headline'] }}</h1>
            <div class="ct-stem"></div>
            <a href="#k3d-catalog" class="ct-bag" style="padding:14px 34px;font-size:11px;">{{ strtoupper($s['hero_cta']) }}</a>
        </section>
        <section class="ct-grid" id="k3d-catalog">
            @foreach($catalog as $i => $item)
                <article class="ct-case" data-k3d-card data-title="{{ $item['title'] }}">
                    <span style="font-size:9px;letter-spacing:.28em;color:var(--k-accent);">REF. 00{{ $i+1 }}</span>
                    <a href="{{ $item['url'] }}" class="ct-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else XII @endif</a>
                    <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:18px;letter-spacing:.06em;">{{ $item['title'] }}</a>
                    <div style="font-size:15px;color:var(--k-accent);">{{ $item['price_formatted'] }}</div>
                    <button type="button" class="ct-bag" style="width:100%;" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">ACQUIRE</button>
                </article>
            @endforeach
        </section>
        <section class="ct-specs">
            <div><strong>72H</strong><span style="font-size:10px;letter-spacing:.2em;color:var(--k-muted);">RESERVE</span></div>
            <div><strong>28.8K</strong><span style="font-size:10px;letter-spacing:.2em;color:var(--k-muted);">VPH</span></div>
            <div><strong>100M</strong><span style="font-size:10px;letter-spacing:.2em;color:var(--k-muted);">DEPTH</span></div>
        </section>
        <footer class="ct-footer">XII · © {{ date('Y') }} {{ strtoupper($brandName) }} · HAUTE HORLOGERIE</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>