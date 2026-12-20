@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('sculpt-form', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Sculpt Form');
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
<link rel="stylesheet" href="{{ asset('themes/sculpt-form/css/sculpt-form.css') }}?v=2">
<div class="t-sculpt-form" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="museumtorus"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header sf-hdr">
            <a href="{{ $storeUrl }}" class="sf-brand">{{ $brandName }}</a>
            <button type="button" class="sf-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG ({{ $bagCount }})</button>
        </header>
        <section class="sf-hero">
            <h1 class="sf-h1">{{ $s['hero_headline'] }}</h1>
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:20px;border-top:1px solid var(--k-line);padding-top:20px;">
                <div class="sf-plate"><div style="font-size:10px;letter-spacing:.26em;color:var(--k-accent);">EXHIBITION · {{ strtoupper($s['eyebrow']) }}</div><p style="margin:6px 0 0;font-size:13px;color:var(--k-muted);max-width:440px;">{{ $s['hero_subtitle'] }}</p></div>
                <a href="#k3d-catalog" class="sf-bag" style="padding:12px 26px;">{{ strtoupper($s['hero_cta']) }}</a>
            </div>
        </section>
        <section class="sf-row" id="k3d-catalog">
            @foreach($catalog as $i => $item)
                <article class="sf-plinth" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="sf-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ sprintf('%02d',$i+1) }}@endif</a>
                    <div class="sf-plate">
                        <div style="font-size:9px;letter-spacing:.26em;color:var(--k-accent);">EXHIB. {{ sprintf('%02d',$i+1) }}</div>
                        <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:24px;display:block;margin:2px 0;">{{ $item['title'] }}</a>
                        <span style="font-size:13px;color:var(--k-muted);">{{ $item['price_formatted'] }}</span>
                    </div>
                    <button type="button" class="sf-bag" style="width:100%;" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Inquire / Acquire</button>
                </article>
            @endforeach
        </section>
        <footer class="sf-footer">© {{ date('Y') }} {{ strtoupper($brandName) }} · SCULPTURAL OBJECTS</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>