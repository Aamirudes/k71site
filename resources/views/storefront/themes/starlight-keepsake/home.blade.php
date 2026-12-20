@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('starlight-keepsake', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Starlight Keepsake');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/starlight-keepsake/css/starlight-keepsake.css') }}?v=1">

<div class="t-starlight-keepsake" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="lantern"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    <div class="k3d-canvas" aria-hidden="true">
        <div class="k3d-canvas-bg"></div>
        <div id="k3d-webgl"></div>
    </div>

    <div class="k3d-layer">
        <header class="k3d-header">
            <a href="{{ $storeUrl }}" class="k3d-brand">{{ $brandName }}</a>
            <nav class="k3d-nav" aria-label="Primary">
                <a href="#k3d-catalog">Collection</a>
                <a href="#k3d-story">Craft</a>
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Account</a>
            </nav>
            <button type="button" class="k3d-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">
                BAG (<span data-k3d-bag>{{ $bagCount }}</span>)
            </button>
        </header>

        <section class="k3d-hero">
            <div class="k3d-wrap k3d-hero-grid">
                <div>
                    <span class="k3d-eye">{{ $s['eyebrow'] }}</span>
                    <h1 class="k3d-h1">{{ $s['hero_headline'] }}</h1>
                    <p class="k3d-sub">{{ $s['hero_subtitle'] }}</p>
                    <div style="display:flex;flex-wrap:wrap;gap:12px;">
                        <a href="#k3d-catalog" class="k3d-btn">{{ $s['hero_cta'] }} →</a>
                        <a href="#k3d-story" class="k3d-btn-ghost">Our Craft</a>
                    </div>
                </div>
                <div class="k3d-stage">
                    @if(!empty($heroImg))
                        <img src="{{ $heroImg }}" alt="{{ $lead['title'] ?? $brandName }}" loading="eager">
                    @endif
                    @if($lead)
                        <div class="k3d-stage-cap">
                            <strong>{{ $lead['title'] }}</strong>
                            <span style="color:var(--k-accent);font-weight:700;">{{ $lead['price_formatted'] }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="k3d-band" id="k3d-catalog">
            <div class="k3d-wrap">
                <div class="k3d-bar">
                    <div>
                        <span class="k3d-eye">CURATED EDITION</span>
                        <h2 class="k3d-sec-h">Signature Pieces</h2>
                    </div>
                    <input type="search" id="k3d-search" class="k3d-search" placeholder="Search collection…" aria-label="Search collection">
                </div>
                <div class="k3d-grid">
                    @foreach($catalog as $item)
                        <article class="k3d-card" data-k3d-card data-title="{{ $item['title'] }}">
                            <a href="{{ $item['url'] }}" class="k3d-media">
                                @if(!empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                                @else
                                    <span style="font-family:var(--k-hfont);font-size:38px;opacity:.3;">{{ substr($item['title'], 0, 1) }}</span>
                                @endif
                                @if($item['has_sale'])
                                    <span class="k3d-disc">-{{ $item['discount_pct'] }}%</span>
                                @endif
                            </a>
                            <div class="k3d-cbody">
                                <div class="k3d-ccat">{{ $item['category'] }}</div>
                                <a href="{{ $item['url'] }}" class="k3d-ctitle">{{ $item['title'] }}</a>
                                <div class="k3d-cprice">
                                    <span>{{ $item['price_formatted'] }}</span>
                                    @if($item['has_sale'])<s>{{ $item['compare_formatted'] }}</s>@endif
                                </div>
                                <button type="button" class="k3d-atc"
                                        data-k3d-atc data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
                                        data-product-id="{{ $item['numeric_id'] ?? '' }}"
                                        data-variant-id="{{ $item['variant_id'] ?? '' }}"
                                        @if(!$item['in_stock']) disabled @endif>
                                    {{ $item['in_stock'] ? 'Add to Bag' : 'Sold Out' }}
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="k3d-story" id="k3d-story">
            <div class="k3d-wrap" style="max-width:740px;">
                <span class="k3d-eye">SIGNATURE CRAFT</span>
                <h2 class="k3d-sec-h" style="margin-bottom:16px;">{{ $m['story_title'] ?? '' }}</h2>
                <p style="font-size:16px;line-height:1.7;color:var(--k-muted);margin:0 auto 28px;">{{ $m['story_body'] ?? '' }}</p>
                <a href="#k3d-catalog" class="k3d-btn">Shop Collection →</a>
            </div>
        </section>

        <footer class="k3d-footer">
            <div class="k3d-wrap" style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:14px;">
                <span>© {{ date('Y') }} {{ $brandName }}</span>
                <div style="display:flex;gap:20px;">
                    <a href="#k3d-catalog">Shop</a>
                    <a href="{{ route('cart.index') }}">Bag</a>
                    <a href="{{ route('pages.refund') }}">Returns</a>
                </div>
            </div>
        </footer>
    </div>
    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=1"></script>