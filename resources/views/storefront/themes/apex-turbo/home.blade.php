@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('apex-turbo', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Apex Turbo');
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
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/apex-turbo/css/apex-turbo.css') }}?v=2">
<div class="t-apex-turbo" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="windtunnel"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <div class="ap-ticker"><span>TRACK-SPEC HARDWARE</span><span>GLOBAL DISPATCH</span></div>
        <header class="k3d-header ap-hdr">
            <a href="{{ $storeUrl }}" class="ap-brand">{{ $brandName }}</a>
            <button type="button" class="ap-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">PIT BAG [<span data-k3d-bag>{{ $bagCount }}</span>]</button>
        </header>
        <section class="ap-hero">
            <span style="font-size:11px;color:var(--k-accent);letter-spacing:.26em;">// {{ $s['eyebrow'] }}</span>
            <h1 class="ap-h1">{{ $s['hero_headline'] }}</h1>
            <p style="max-width:520px;font-size:13px;color:var(--k-muted);line-height:1.7;margin:0 0 24px;">{{ $s['hero_subtitle'] }}</p>
            <a href="#k3d-catalog" class="ap-cta">{{ $s['hero_cta'] }} →</a>
            <div class="ap-hud">
                <div><strong>{{ count($catalog) }}</strong><span>SKUs Online</span></div>
                <div><strong>-18%</strong><span>Avg Weight</span></div>
                <div><strong>24H</strong><span>Pit Dispatch</span></div>
            </div>
        </section>
        <section class="ap-sec" id="k3d-catalog">
            <div class="ap-bar">
                <strong style="font-family:var(--k-hfont);font-size:24px;letter-spacing:.08em;">PARTS CATALOG</strong>
                <input type="search" id="k3d-search" class="ap-search" placeholder="Filter part code or name…" aria-label="Search parts">
            </div>
            <div class="ap-grid">
                @foreach($catalog as $i => $item)
                    <article class="ap-card" data-k3d-card data-title="{{ $item['title'] }}">
                        <span class="ap-code">P-{{ sprintf('%02d', $i+1) }}</span>
                        <a href="{{ $item['url'] }}" class="ap-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ sprintf('%02d', $i+1) }}@endif</a>
                        <div class="ap-body">
                            <span style="font-size:10px;color:var(--k-muted);text-transform:uppercase;">{{ $item['category'] }}</span>
                            <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:24px;line-height:1.05;font-weight:700;">{{ $item['title'] }}</a>
                            <div style="font-size:16px;font-weight:700;color:var(--k-accent);">{{ $item['price_formatted'] }}</div>
                            <button type="button" class="ap-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}" @if(!$item['in_stock']) disabled @endif>{{ $item['in_stock']?'ADD TO BUILD':'OUT OF STOCK' }}</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        <footer class="ap-footer">© {{ date('Y') }} {{ strtoupper($brandName) }} · MOTORSPORT DIVISION</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>