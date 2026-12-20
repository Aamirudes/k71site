@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('kairo-ember', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Kairo Ember');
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
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/kairo-ember/css/kairo-ember.css') }}?v=2">
<div class="t-kairo-ember" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="ember"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header ke-hdr">
            <div class="ke-hdr-top">
                <nav class="ke-nav" aria-label="Primary"><a href="#k3d-catalog">Menu</a><a href="#ke-fire">Kitchen</a></nav>
                <a href="{{ $storeUrl }}" class="ke-mark">{{ $brandName }}<small>Omakase &amp; Flame</small></a>
                <button type="button" class="ke-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">ORDER (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </div>
        </header>

        <section class="ke-hero">
            <div>
                <span class="ke-hero-eye">{{ $s['eyebrow'] }}</span>
                <h1 class="ke-hero-h1">{{ $s['hero_headline'] }}</h1>
                <p class="ke-hero-sub">{{ $s['hero_subtitle'] }}</p>
                <a href="#k3d-catalog" class="ke-cta">{{ $s['hero_cta'] }} →</a>
            </div>
            <div class="ke-course-strip">
                @foreach(array_slice($catalog, 0, 4) as $ci => $citem)
                    <a href="{{ $citem['url'] }}" class="ke-course-pill">
                        <span>COURSE 0{{ $ci + 1 }}</span>
                        <strong>{{ $citem['title'] }}</strong>
                        <small style="color:var(--k-muted);">{{ $citem['price_formatted'] }}</small>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="ke-menu-sec" id="k3d-catalog">
            <div class="ke-menu-head">
                <div>
                    <span class="ke-hero-eye">TONIGHT'S SELECTION</span>
                    <h2>Tasting Menu</h2>
                </div>
                <input type="search" id="k3d-search" class="ke-search" placeholder="Find a course…" aria-label="Find a course">
            </div>
            @foreach($catalog as $idx => $item)
                <article class="ke-row" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="ke-thumb">
                        @if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ sprintf('%02d', $idx + 1) }}@endif
                    </a>
                    <div class="ke-row-meta">
                        <span class="ke-row-num">№ {{ sprintf('%02d', $idx + 1) }} · {{ $item['category'] }}</span>
                        <a href="{{ $item['url'] }}" class="ke-row-title">{{ $item['title'] }}</a>
                    </div>
                    <div class="ke-row-price">
                        {{ $item['price_formatted'] }}
                        @if($item['has_sale'])<s>{{ $item['compare_formatted'] }}</s>@endif
                    </div>
                    <button type="button" class="ke-row-btn" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}" @if(!$item['in_stock']) disabled @endif>{{ $item['in_stock']?'Order':'Sold Out' }}</button>
                </article>
            @endforeach
        </section>

        <section class="ke-fire" id="ke-fire">
            <div class="ke-fire-grid">
                <div>
                    <span class="ke-hero-eye">OPEN-FIRE HEARTH</span>
                    <h2 style="font-family:var(--k-hfont);font-size:clamp(30px,5vw,48px);margin:10px 0 14px;">{{ $m['story_title'] ?? 'Charred to Order' }}</h2>
                    <p style="color:var(--k-muted);font-size:15px;line-height:1.75;margin:0;">{{ $m['story_body'] ?? '' }}</p>
                </div>
                <div class="ke-stats">
                    <div class="ke-stat"><strong>850°</strong><span>Binchotan</span></div>
                    <div class="ke-stat"><strong>12</strong><span>Seats</span></div>
                    <div class="ke-stat"><strong>24h</strong><span>Marinade</span></div>
                </div>
            </div>
        </section>

        <footer class="ke-footer">
            <div style="font-family:var(--k-hfont);font-size:20px;color:var(--k-ink);margin-bottom:10px;letter-spacing:.14em;">{{ strtoupper($brandName) }}</div>
            <div style="display:flex;justify-content:center;gap:22px;margin-bottom:14px;"><a href="#k3d-catalog">Menu</a><a href="{{ route('cart.index') }}">Order Bag</a><a href="{{ route('pages.refund') }}">Policy</a></div>
            <div>© {{ date('Y') }} {{ $brandName }}</div>
        </footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>