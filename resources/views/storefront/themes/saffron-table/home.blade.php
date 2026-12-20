@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('saffron-table', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Saffron Table');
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
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,500;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/saffron-table/css/saffron-table.css') }}?v=2">
<div class="t-saffron-table" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="turntable"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <div class="st-announce">Small-Batch Pantry · Freshly Ground &amp; Shipped Warm</div>
        <header class="k3d-header st-hdr">
            <div class="st-hdr-in">
                <nav class="st-nav" aria-label="Primary"><a href="#k3d-catalog">Pantry</a><a href="#st-journal">Journal</a><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Orders</a></nav>
                <a href="{{ $storeUrl }}" class="st-brand">{{ $brandName }}</a>
                <button type="button" class="st-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Basket · <span data-k3d-bag>{{ $bagCount }}</span></button>
            </div>
        </header>

        <section class="st-hero">
            <div class="st-hero-photo">
                @if(!empty($heroImg))<img src="{{ $heroImg }}" alt="{{ $lead['title'] ?? $brandName }}">@endif
            </div>
            <div class="st-hero-stamp">
                <span class="st-eye">{{ $s['eyebrow'] }}</span>
                <h1 class="st-h1">{{ $s['hero_headline'] }}</h1>
                <p style="font-size:15px;line-height:1.7;color:var(--k-muted);margin:0 0 24px;">{{ $s['hero_subtitle'] }}</p>
                <a href="#k3d-catalog" class="st-cta">{{ $s['hero_cta'] }} →</a>
            </div>
        </section>

        <div class="st-cats" id="k3d-catalog">
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                @foreach($cats as $c)<span class="st-pill">{{ $c }}</span>@endforeach
            </div>
            <input type="search" id="k3d-search" class="st-search" placeholder="Search spices &amp; pantry…" aria-label="Search pantry">
        </div>

        <section class="st-grid-sec">
            <div class="st-grid">
                @foreach($catalog as $item)
                    <article class="st-card" data-k3d-card data-title="{{ $item['title'] }}">
                        <a href="{{ $item['url'] }}" class="st-arch">
                            @if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ substr($item['title'], 0, 1) }}@endif
                        </a>
                        <span class="st-eye" style="margin-bottom:4px;font-size:10px;">{{ $item['category'] }}</span>
                        <a href="{{ $item['url'] }}" class="st-ctitle">{{ $item['title'] }}</a>
                        <div class="st-cprice">{{ $item['price_formatted'] }}@if($item['has_sale'])<s>{{ $item['compare_formatted'] }}</s>@endif</div>
                        <button type="button" class="st-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}" @if(!$item['in_stock']) disabled @endif>{{ $item['in_stock']?'Add to Basket':'Sold Out' }}</button>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="st-story" id="st-journal">
            <div class="st-story-in">
                <div><span class="st-eye">FROM THE TABLE</span><h2 style="font-family:var(--k-hfont);font-size:clamp(30px,4vw,46px);font-style:italic;margin:0;">{{ $m['story_title'] ?? 'Heirloom Harvests' }}</h2></div>
                <div><p style="font-size:16px;line-height:1.75;color:var(--k-muted);margin:0 0 22px;">{{ $m['story_body'] ?? '' }}</p><a href="#k3d-catalog" class="st-cta">Explore Pantry</a></div>
            </div>
        </section>

        <footer class="st-footer">
            <div><div style="font-family:var(--k-hfont);font-size:24px;font-style:italic;color:var(--k-ink);margin-bottom:8px;">{{ $brandName }}</div><p style="margin:0;max-width:340px;">Thoughtfully sourced spices, table staples, and warm pantry gifts.</p></div>
            <div><strong style="color:var(--k-ink);display:block;margin-bottom:8px;">Shop</strong><a href="#k3d-catalog" style="display:block;margin-bottom:6px;">All Pantry</a><a href="{{ route('cart.index') }}" style="display:block;">Your Basket</a></div>
            <div><strong style="color:var(--k-ink);display:block;margin-bottom:8px;">House</strong><a href="{{ route('pages.refund') }}" style="display:block;margin-bottom:6px;">Returns &amp; Care</a><span>© {{ date('Y') }} {{ $brandName }}</span></div>
        </footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>