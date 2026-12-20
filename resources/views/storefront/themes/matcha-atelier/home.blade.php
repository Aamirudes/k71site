@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('matcha-atelier', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Matcha Atelier');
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
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/matcha-atelier/css/matcha-atelier.css') }}?v=2">
<div class="t-matcha-atelier" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="zenrings"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer ma-shell">
        <aside class="k3d-header ma-rail">
            <a href="{{ $storeUrl }}" class="ma-brand">{{ $brandName }}</a>
            <nav class="ma-links" aria-label="Primary"><a href="#k3d-catalog">Tea</a><a href="#ma-steep">Ritual</a><a href="{{ route('cart.index') }}">Bag</a></nav>
            <button type="button" class="ma-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}" aria-label="Bag"><span data-k3d-bag>{{ $bagCount }}</span></button>
        </aside>
        <div>
            <section class="ma-hero">
                <span style="font-size:10px;letter-spacing:.34em;text-transform:uppercase;color:var(--k-accent);">{{ $s['eyebrow'] }}</span>
                <h1 class="ma-h1">{{ $s['hero_headline'] }}</h1>
                <p style="max-width:440px;color:var(--k-muted);font-size:14px;line-height:1.7;margin:0 0 26px;">{{ $s['hero_subtitle'] }}</p>
                <a href="#k3d-catalog" class="ma-cta">{{ $s['hero_cta'] }}</a>
                @if(!empty($heroImg))
                    <div class="ma-medallion"><img src="{{ $heroImg }}" alt="{{ $lead['title'] ?? $brandName }}"></div>
                @endif
            </section>

            <section class="ma-catalog" id="k3d-catalog">
                <div class="ma-bar">
                    <span style="font-family:var(--k-hfont);font-size:28px;font-style:italic;">Seasonal Cultivars</span>
                    <input type="search" id="k3d-search" class="ma-search" placeholder="Search tea &amp; ceramics…" aria-label="Search">
                </div>
                <div class="ma-grid">
                    @foreach($catalog as $idx => $item)
                        <article class="ma-card" data-k3d-card data-title="{{ $item['title'] }}">
                            <a href="{{ $item['url'] }}" class="ma-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ sprintf('%02d', $idx + 1) }}@endif</a>
                            <div class="ma-meta">
                                <a href="{{ $item['url'] }}" class="ma-title">{{ $item['title'] }}</a>
                                <span class="ma-price">{{ $item['price_formatted'] }}</span>
                            </div>
                            <span style="font-size:11px;color:var(--k-muted);letter-spacing:.12em;text-transform:uppercase;margin-top:4px;">{{ sprintf('%02d', $idx + 1) }} · {{ $item['category'] }}</span>
                            <button type="button" class="ma-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}" @if(!$item['in_stock']) disabled @endif>{{ $item['in_stock']?'Reserve':'Restocking' }}</button>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="ma-steep" id="ma-steep">
                <div><strong>75°C</strong><span>Water Temp</span></div>
                <div><strong>80s</strong><span>First Steep</span></div>
                <div><strong>Uji</strong><span>Shade Grown</span></div>
            </section>

            <footer class="ma-footer">© {{ date('Y') }} {{ $brandName }} · First Harvest</footer>
        </div>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>