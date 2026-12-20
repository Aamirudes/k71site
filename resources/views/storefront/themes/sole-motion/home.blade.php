@php
    $smService = app(\App\Services\Storefront\Themes\SoleMotionThemeService::class);
    $smPayload = $smService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $smPayload['settings'];
    $catalog = $smPayload['catalog'];
    $categories = $smPayload['categories'];
    $sizes = $smPayload['sizes'];

    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'SOLE MOTION');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#sm-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');

    $leadShoe = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($leadShoe['image'] ?? '');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/sole-motion/css/sole-motion.css') }}?v=1">

<div class="sm-root"
     id="sm-top"
     data-animation="{{ $s['animation_intensity'] }}"
     style="--sm-lime: {{ $s['accent_lime'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    {{-- Reusable Three.js Plinth & Chevron Tread Stage --}}
    <div class="sm-canvas-wrap" aria-hidden="true">
        <div class="sm-fallback-grid"></div>
        <div id="sm-webgl-mount"></div>
    </div>

    <div class="sm-layer">
        {{-- Compact Lab Header --}}
        <header class="sm-header">
            <a href="{{ $storeUrl }}" class="sm-brand">{{ $brandName }}</a>
            <nav class="sm-nav-links" aria-label="Primary">
                <a href="#sm-terrain">Terrain</a>
                <a href="#sm-lab">Sole Lab</a>
                <a href="#sm-wall">Sneaker Wall</a>
                <a href="#sm-drop">Drop</a>
            </nav>
            <div class="sm-h-actions">
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="sm-icon-btn" aria-label="Account">ACCT</a>
                <button type="button" class="sm-icon-btn"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                        aria-label="Open Bag">
                    BAG <span class="sm-bag-num" data-sm-bag>{{ $bagCount }}</span>
                </button>
                <button type="button" class="sm-icon-btn sm-menu-trigger" data-sm-menu-open aria-label="Open menu">☰</button>
            </div>
        </header>

        {{-- Mobile Drawer --}}
        <div class="sm-drawer" id="sm-drawer" role="dialog" aria-label="Navigation">
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:18px;border-bottom:1px solid var(--sm-line);">
                <span class="sm-brand">{{ $brandName }}</span>
                <button type="button" data-sm-menu-close class="sm-icon-btn" aria-label="Close">✕</button>
            </div>
            <nav class="sm-drawer-nav">
                <a href="#sm-terrain" data-sm-menu-close>Terrain</a>
                <a href="#sm-lab" data-sm-menu-close>Sole Lab</a>
                <a href="#sm-wall" data-sm-menu-close>Sneaker Wall</a>
                <a href="#sm-drop" data-sm-menu-close>Collection Drop</a>
                <a href="{{ route('cart.index') }}">Bag ({{ $bagCount }})</a>
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">{{ auth()->check() ? 'Orders' : 'Sign In' }}</a>
            </nav>
        </div>

        {{-- SCENE 01: The Shoe Emerges --}}
        <section class="sm-hero">
            <div class="sm-wrap sm-hero-grid">
                <div>
                    <span class="sm-mono-label">{{ $s['eyebrow'] }}</span>
                    <h1 class="sm-hero-title">{{ $s['hero_headline'] }}</h1>
                    <p class="sm-hero-sub">{{ $s['hero_subtitle'] }}</p>
                    <div class="sm-hero-btns">
                        <a href="#sm-wall" class="sm-btn-lime">{{ $s['hero_cta_primary'] }} →</a>
                        <a href="#sm-drop" class="sm-btn-outline">{{ $s['hero_cta_secondary'] }}</a>
                    </div>
                </div>

                <div class="sm-hero-stage">
                    @if(!empty($heroImg))
                        <img src="{{ $heroImg }}" alt="{{ $leadShoe['title'] ?? $brandName }}" loading="eager">
                    @else
                        <div style="text-align:center;padding:28px;">
                            <div style="font-family:var(--sm-mono);font-size:11px;letter-spacing:.22em;color:var(--sm-lime);margin-bottom:8px;">{{ $leadShoe['sku'] ?? 'STAGE_01' }}</div>
                            <div style="font-family:var(--sm-display);font-size:clamp(34px,5vw,52px);font-weight:800;text-transform:uppercase;line-height:.95;">{{ $leadShoe['title'] ?? $brandName }}</div>
                        </div>
                    @endif
                    @if($leadShoe)
                        <div class="sm-plinth-info">
                            <span>{{ $leadShoe['category'] }}</span>
                            <strong style="color:var(--sm-lime);">{{ $leadShoe['price_formatted'] }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- SCENE 03: Choose Your Terrain --}}
        @if(!empty($categories))
            <section class="sm-band sm-reveal" id="sm-terrain">
                <div class="sm-wrap">
                    <span class="sm-mono-label">TERRAIN INDEX</span>
                    <h2 class="sm-sec-title">CHOOSE YOUR TERRAIN.</h2>
                    <div class="sm-terrain-grid">
                        @foreach($categories as $cat)
                            <a href="#sm-wall" class="sm-terrain-card">
                                @if(!empty($cat['image']))
                                    <img src="{{ $cat['image'] }}" alt="{{ $cat['name'] }}" loading="lazy">
                                @endif
                                <span class="sm-terrain-label">{{ $cat['name'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- SCENE 04 & 05: The Sole Lab + Verified Specs --}}
        <section class="sm-lab-band sm-reveal" id="sm-lab">
            <div class="sm-wrap sm-lab-grid">
                <div>
                    <span class="sm-mono-label">TRACTION GEOMETRY</span>
                    <h2 class="sm-sec-title">{{ $s['sole_lab_headline'] }}</h2>
                    <p style="font-size:15px;line-height:1.65;color:var(--sm-titanium);max-width:440px;margin:16px 0 0;">
                        {{ $s['anatomy_headline'] }} Every listing displays only verified sizes, pricing, and inventory directly from {{ $brandName }}.
                    </p>
                    <div class="sm-spec-list">
                        <div class="sm-spec-box"><strong>{{ count($catalog) }}</strong><span>ACTIVE PAIRS</span></div>
                        <div class="sm-spec-box"><strong>{{ count($sizes) }}</strong><span>AVAILABLE SIZES</span></div>
                    </div>
                </div>
                <div class="sm-tread-preview">
                    <div>
                        <div class="sm-mono-label" style="margin-bottom:8px;">OUTSOLE PATTERN · PROCEDURAL 3D</div>
                        <div style="font-family:var(--sm-display);font-size:44px;font-weight:800;letter-spacing:.04em;">CHEVRON LAB</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SCENE 06 & 07: The Sneaker Wall & Find Your Fit --}}
        <section class="sm-band sm-reveal" id="sm-wall">
            <div class="sm-wrap">
                <span class="sm-mono-label">FIND YOUR FIT</span>
                <h2 class="sm-sec-title">THE SNEAKER WALL.</h2>

                <div class="sm-toolbar">
                    <input type="search" id="sm-filter-q" class="sm-search" placeholder="Search footwear models..." aria-label="Search footwear">
                    @if(!empty($sizes))
                        <div class="sm-size-chips" role="group" aria-label="Filter by size">
                            @foreach(array_slice($sizes, 0, 8) as $sz)
                                <button type="button" class="sm-size-chip" data-sm-size-filter="{{ $sz }}">{{ $sz }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="sm-wall-grid">
                    @foreach($catalog as $item)
                        <article class="sm-pcard"
                                 data-sm-card
                                 data-title="{{ $item['title'] }}"
                                 data-sizes="{{ strtolower(implode(',', $item['sizes'])) }}">
                            <a href="{{ $item['url'] }}" class="sm-pmedia">
                                @if(!empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                                @else
                                    <span style="font-family:var(--sm-display);font-size:40px;color:rgba(244,245,246,.16);">{{ $item['sku'] }}</span>
                                @endif
                                <span class="sm-psku">{{ $item['sku'] }}</span>
                                @if($item['has_sale'])
                                    <span class="sm-psale">-{{ $item['discount_pct'] }}%</span>
                                @endif
                            </a>
                            <div class="sm-pbody">
                                <div class="sm-pcat">{{ $item['category'] }}</div>
                                <a href="{{ $item['url'] }}" class="sm-ptitle">{{ $item['title'] }}</a>
                                <div class="sm-pprice">
                                    <span>{{ $item['price_formatted'] }}</span>
                                    @if($item['has_sale'])
                                        <s>{{ $item['compare_formatted'] }}</s>
                                    @endif
                                </div>
                                @if(!empty($item['sizes']))
                                    <div class="sm-psizes">{{ implode(' / ', array_slice($item['sizes'], 0, 4)) }}</div>
                                @endif
                                <button type="button" class="sm-patc"
                                        data-sm-atc
                                        data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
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

        {{-- SCENE 09: The Collection Drop --}}
        <section class="sm-band sm-reveal" id="sm-drop">
            <div class="sm-wrap" style="text-align:center;">
                <span class="sm-mono-label">FEATURED DROP</span>
                <h2 class="sm-sec-title" style="margin:12px auto 18px;">{{ $s['drop_headline'] }}</h2>
                <a href="#sm-wall" class="sm-btn-lime">Browse Active Inventory →</a>
            </div>
        </section>

        {{-- SCENE 12: Final Step --}}
        <section class="sm-final">
            <div class="sm-wrap">
                <h2 class="sm-hero-title" style="margin:0 auto 14px;">{{ $s['final_headline'] }}</h2>
                <p style="font-size:16px;color:var(--sm-titanium);margin:0 auto 28px;">{{ $s['final_subtitle'] }}</p>
                <a href="#sm-wall" class="sm-btn-lime">{{ $s['final_cta'] }} →</a>
            </div>
        </section>

        <footer class="sm-footer">
            <div class="sm-wrap sm-footer-row">
                <span>© {{ date('Y') }} {{ $brandName }} · SOLE MOTION</span>
                <div style="display:flex;flex-wrap:wrap;gap:16px 24px;">
                    <a href="#sm-wall">Shop All</a>
                    <a href="{{ route('cart.index') }}">Bag</a>
                    <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Orders</a>
                    <a href="{{ route('pages.refund') }}">Returns</a>
                </div>
            </div>
        </footer>
    </div>

    <div class="sm-toast" id="sm-toast" role="status" aria-live="polite"></div>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script defer src="{{ asset('themes/sole-motion/js/sole-motion.js') }}?v=1"></script>
