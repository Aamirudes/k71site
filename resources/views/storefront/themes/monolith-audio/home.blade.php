@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('monolith-audio', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Monolith Audio');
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
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Inter:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/monolith-audio/css/monolith-audio.css') }}?v=2">
<div class="t-monolith-audio" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="waveform"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header mo-hdr">
            <a href="{{ $storeUrl }}" class="mo-rec"><span class="mo-dot"></span>{{ strtoupper($brandName) }}</a>
            <input type="search" id="k3d-search" style="background:#141418;border:1px solid var(--k-line);color:#fff;padding:6px 10px;font-family:var(--k-hfont);font-size:11px;max-width:190px;width:40%;" placeholder="FILTER SKU" aria-label="Search">
            <button type="button" class="mo-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG [<span data-k3d-bag>{{ $bagCount }}</span>]</button>
        </header>
        <section class="mo-hero">
            <span style="font-family:var(--k-hfont);font-size:11px;color:var(--k-accent);letter-spacing:.14em;">[00] {{ strtoupper($s['eyebrow']) }}</span>
            <h1 class="mo-h1">{{ $s['hero_headline'] }}</h1>
            <p style="max-width:520px;color:var(--k-muted);font-size:15px;line-height:1.6;margin:0 0 22px;">{{ $s['hero_subtitle'] }}</p>
            <a href="#k3d-catalog" style="display:inline-flex;background:var(--k-accent);color:#0B0B0D;padding:12px 24px;font-family:var(--k-hfont);font-weight:700;font-size:12px;">{{ strtoupper($s['hero_cta']) }} →</a>
            <div class="mo-wave" aria-hidden="true">
                @foreach([24,48,80,36,96,62,40,92,70,32,85,54,28,74,44,88,60,34] as $h)<span style="height:{{ $h }}%;"></span>@endforeach
            </div>
        </section>
        <section class="mo-matrix" id="k3d-catalog">
            @foreach($catalog as $i => $item)
                <article class="mo-cell" data-k3d-card data-title="{{ $item['title'] }}">
                    <div style="display:flex;justify-content:space-between;font-family:var(--k-hfont);font-size:10px;color:var(--k-muted);"><span>CH-{{ sprintf('%02d',$i+1) }}</span><span class="mo-dot" style="width:6px;height:6px;"></span></div>
                    <a href="{{ $item['url'] }}" class="mo-cimg">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ sprintf('%02d',$i+1) }}@endif</a>
                    <a href="{{ $item['url'] }}" style="font-weight:700;font-size:15px;">{{ $item['title'] }}</a>
                    <div class="mo-cfoot">
                        <span style="color:var(--k-accent);font-weight:700;">{{ $item['price_formatted'] }}</span>
                        <button type="button" class="mo-add" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">+ ADD</button>
                    </div>
                </article>
            @endforeach
        </section>
        <footer class="mo-footer">© {{ date('Y') }} {{ strtoupper($brandName) }} · HI-FI HARDWARE SYSTEM</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>