@php
    $amService = app(\App\Services\Storefront\Themes\AtelierMotionThemeService::class);
    $amPayload = $amService->buildPayload(
        $vendor ?? null,
        $config ?? [],
        $products ?? null,
        $vendorCategories ?? null,
        $forceDemo ?? false
    );
    $s = $amPayload['settings'];
    $catalog = $amPayload['catalog'];
    $categories = $amPayload['categories'];
    $sizes = $amPayload['sizes'];

    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'ATELIER MOTION');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#am-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');

    $heroImg = $s['hero_image'] ?: ($catalog[0]['image'] ?? '');
    $campaignImg = $s['campaign_image'] ?: ($catalog[1]['image'] ?? ($catalog[0]['image'] ?? ''));
    $macroImg = $catalog[2]['image'] ?? ($catalog[0]['image'] ?? '');
    $leadProduct = $catalog[0] ?? null;
    $editSide = array_slice($catalog, 1, 4);
    $styleWith = array_slice($catalog, 0, 4);
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/atelier-motion/css/atelier-motion.css') }}?v=1">

<div class="am-root"
     id="am-top"
     data-am-mode="{{ $s['default_mode'] }}"
     data-animation="{{ $s['animation_intensity'] }}"
     style="--am-oxblood: {{ $s['accent_oxblood'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    {{-- Reusable Single Three.js Cloth-Ribbon Stage + CSS Fallback --}}
    <div class="am-canvas-stage" aria-hidden="true">
        <div class="am-fallback-ribbon"></div>
        <div id="am-webgl-mount"></div>
    </div>

    <div class="am-content-layer">
        {{-- Minimal Luxury Header --}}
        <header class="am-header">
            <div class="am-h-left">
                <button type="button" class="am-h-btn" data-am-menu-open aria-label="Open menu">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><line x1="3" y1="8" x2="21" y2="8"/><line x1="3" y1="16" x2="21" y2="16"/></svg>
                    <span class="am-h-label">Menu</span>
                </button>
                <a href="#am-shop" class="am-h-btn">
                    <span class="am-h-label">Search</span>
                </a>
            </div>

            <a href="{{ $storeUrl }}" class="am-brand">{{ $brandName }}</a>

            <div class="am-h-right">
                <button type="button" class="am-h-btn am-h-label" data-am-mode-toggle aria-label="Toggle color appearance">
                    {{ $s['default_mode'] === 'dark' ? 'IVORY' : 'ESPRESSO' }}
                </button>
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="am-h-btn am-h-account-btn" aria-label="Account">
                    <span class="am-h-label">Account</span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M5 20c0-3.5 3.2-6 7-6s7 2.5 7 6"/></svg>
                </a>
                <button type="button" class="am-h-btn"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                        aria-label="Open Bag">
                    <span class="am-h-label">Bag</span>
                    <span class="am-bag-dot">(<span data-am-bag>{{ $bagCount }}</span>)</span>
                </button>
            </div>
        </header>

        {{-- Full-Screen Editorial Drawer --}}
        <div class="am-drawer" id="am-drawer" role="dialog" aria-label="Navigation Menu">
            <div class="am-drawer-top">
                <span style="font-family:var(--am-display);font-size:22px;letter-spacing:.14em;text-transform:uppercase;">{{ $brandName }}</span>
                <button type="button" data-am-menu-close aria-label="Close menu" style="background:none;border:0;color:#F4EFE8;font-size:24px;min-width:44px;min-height:44px;">✕</button>
            </div>
            <nav class="am-drawer-nav">
                <a href="#am-campaign" data-am-menu-close>Campaign Film</a>
                <a href="#am-runway" data-am-menu-close>Runway Study</a>
                <a href="#am-styles" data-am-menu-close>Shop by Style</a>
                <a href="#am-edit" data-am-menu-close>Collection Edit</a>
                <a href="#am-shop" data-am-menu-close>All Pieces</a>
                @foreach(array_slice($categories, 0, 5) as $cat)
                    <a href="#am-shop" data-am-menu-close>{{ $cat['name'] }}</a>
                @endforeach
                <a href="{{ route('cart.index') }}">Bag ({{ $bagCount }})</a>
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">{{ auth()->check() ? 'Orders' : 'Sign In' }}</a>
            </nav>
        </div>

        {{-- SCENE 01: The Living Fashion Cover --}}
        <section class="am-hero">
            <div class="am-wrap am-hero-grid">
                <div>
                    <span class="am-eyebrow">{{ $s['eyebrow'] }}</span>
                    <h1 class="am-hero-title">{{ $s['hero_headline'] }}</h1>
                    <p class="am-hero-sub">{{ $s['hero_subtitle'] }}</p>
                    <div class="am-hero-actions">
                        <a href="#am-edit" class="am-btn-ink">{{ $s['hero_cta_primary'] }}</a>
                        <a href="#am-shop" class="am-btn-line">{{ $s['hero_cta_secondary'] }}</a>
                    </div>
                </div>

                <div class="am-hero-frame">
                    @if(!empty($heroImg))
                        <img src="{{ $heroImg }}" alt="{{ $brandName }} campaign cover" loading="eager">
                    @endif
                    <div class="am-hero-plate">
                        <div class="am-hero-plate-mark">{{ $leadProduct['title'] ?? $brandName }}</div>
                        <div class="am-hero-plate-meta">{{ $leadProduct['price_formatted'] ?? 'Seasonal Edition' }}</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SCENE 02: The Campaign Film Spread --}}
        <section class="am-scene am-reveal" id="am-campaign">
            <div class="am-wrap am-campaign-grid">
                <div class="am-media-tall">
                    @if(!empty($campaignImg))
                        <img src="{{ $campaignImg }}" alt="{{ $brandName }} campaign editorial" loading="lazy">
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:flex-end;padding:34px;background:linear-gradient(155deg,#261F1A 0%,#6E1F2A 100%);color:#F4EFE8;">
                            <div style="font-family:var(--am-display);font-style:italic;font-size:38px;">Chapter I — Silhouette</div>
                        </div>
                    @endif
                </div>

                <div class="am-editorial-copy">
                    <div class="am-media-macro">
                        @if(!empty($macroImg))
                            <img src="{{ $macroImg }}" alt="{{ $brandName }} detail study" loading="lazy">
                        @else
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#F4EFE8;font-family:var(--am-display);font-size:28px;font-style:italic;padding:20px;text-align:center;">
                                Light &amp; Drape
                            </div>
                        @endif
                    </div>
                    <span class="am-eyebrow">CHAPTER 01 · CAMPAIGN FILM</span>
                    <h2>{{ $s['detail_heading'] }}</h2>
                    <p>{{ $s['detail_caption'] }}</p>
                    <div style="margin-top:22px;">
                        <a href="#am-runway" class="am-btn-line">View Runway Study</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- SCENE 03: The Runway Transformation --}}
        <section class="am-runway" id="am-runway">
            <div class="am-wrap am-runway-inner">
                <span class="am-eyebrow" style="color:rgba(244,239,232,.68);">CHAPTER 02 · RUNWAY STUDY</span>
                <h2>{{ $s['runway_title'] }}</h2>
                <p style="font-size:15px;color:rgba(244,239,232,.78);max-width:520px;margin:0 auto;">{{ $s['runway_caption'] }}</p>

                <div class="am-runway-frame">
                    @if(!empty($heroImg))
                        <img src="{{ $heroImg }}" alt="{{ $s['runway_title'] }}" loading="lazy">
                    @else
                        <div style="padding:32px;font-family:var(--am-display);font-style:italic;font-size:clamp(28px,4vw,46px);color:#F4EFE8;">
                            {{ $brandName }} — Runway Sequence
                        </div>
                    @endif
                </div>

                <a href="#am-shop" class="am-btn-ink" style="background:#F4EFE8;color:#141210 !important;border-color:#F4EFE8;">
                    Enter The Shop
                </a>
            </div>
        </section>

        {{-- SCENE 04: Shop By Style --}}
        @if(!empty($categories))
            <section class="am-scene am-reveal" id="am-styles">
                <div class="am-wrap">
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:36px;">
                        <div>
                            <span class="am-eyebrow">CHAPTER 03</span>
                            <h2 style="font-family:var(--am-display);font-size:clamp(32px,4.5vw,52px);font-weight:400;margin:8px 0 0;">Shop by Style</h2>
                        </div>
                        <a href="#am-shop" class="am-eyebrow" style="color:var(--am-oxblood);">All Pieces →</a>
                    </div>
                    <div class="am-style-grid">
                        @foreach(array_slice($categories, 0, 4) as $cat)
                            <a href="#am-shop" class="am-style-card" style="background: {{ $cat['tone'] }};">
                                @if(!empty($cat['image']))
                                    <img src="{{ $cat['image'] }}" alt="{{ $cat['name'] }}" loading="lazy">
                                @endif
                                <div class="am-style-scrim"></div>
                                <span class="am-style-name">{{ $cat['name'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- SCENE 05: The Collection Edit (Asymmetric Lead + Paired Cards) --}}
        <section class="am-scene am-reveal" id="am-edit">
            <div class="am-wrap">
                <div style="margin-bottom:36px;">
                    <span class="am-eyebrow">CHAPTER 04 · CURATED</span>
                    <h2 style="font-family:var(--am-display);font-size:clamp(32px,4.5vw,52px);font-weight:400;margin:8px 0 0;">The Collection Edit</h2>
                </div>

                <div class="am-edit-grid">
                    @if($leadProduct)
                        <article class="am-pcard">
                            <a href="{{ $leadProduct['url'] }}" class="am-pmedia" style="background: {{ $leadProduct['tone'] }};">
                                @if(!empty($leadProduct['image']))
                                    <img src="{{ $leadProduct['image'] }}" alt="{{ $leadProduct['title'] }}" loading="lazy">
                                @else
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#F4EFE8;font-family:var(--am-display);font-style:italic;font-size:34px;padding:24px;text-align:center;">
                                        {{ $leadProduct['category'] }}
                                    </div>
                                @endif
                                @if($leadProduct['has_sale'])
                                    <span class="am-pbadge">-{{ $leadProduct['discount_pct'] }}%</span>
                                @endif
                            </a>
                            <div class="am-pmeta">{{ $leadProduct['category'] }}</div>
                            <a href="{{ $leadProduct['url'] }}" class="am-ptitle" style="font-size:28px;">{{ $leadProduct['title'] }}</a>
                            <div class="am-prow">
                                <span><strong>{{ $leadProduct['price_formatted'] }}</strong>@if($leadProduct['has_sale'])<s>{{ $leadProduct['compare_formatted'] }}</s>@endif</span>
                                <span style="font-size:11px;color:var(--am-muted);">{{ $leadProduct['in_stock'] ? 'In Stock' : 'Sold Out' }}</span>
                            </div>
                            @if(!empty($leadProduct['sizes']))
                                <div class="am-psizes">{{ implode(' · ', array_slice($leadProduct['sizes'], 0, 5)) }}</div>
                            @endif
                            <button type="button" class="am-patc"
                                    data-am-atc
                                    data-demo="{{ $leadProduct['is_demo'] ? '1' : '0' }}"
                                    data-product-id="{{ $leadProduct['numeric_id'] ?? '' }}"
                                    data-variant-id="{{ $leadProduct['variant_id'] ?? '' }}">
                                {{ $leadProduct['in_stock'] ? 'Add to Bag' : 'Out of Stock' }}
                            </button>
                        </article>
                    @endif

                    <div class="am-edit-side">
                        @foreach($editSide as $item)
                            <article class="am-pcard">
                                <a href="{{ $item['url'] }}" class="am-pmedia" style="background: {{ $item['tone'] }};">
                                    @if(!empty($item['image']))
                                        <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                                    @else
                                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#F4EFE8;font-family:var(--am-display);font-style:italic;font-size:22px;padding:14px;text-align:center;">
                                            {{ $item['category'] }}
                                        </div>
                                    @endif
                                    @if($item['has_sale'])
                                        <span class="am-pbadge">-{{ $item['discount_pct'] }}%</span>
                                    @endif
                                </a>
                                <div class="am-pmeta">{{ $item['category'] }}</div>
                                <a href="{{ $item['url'] }}" class="am-ptitle">{{ $item['title'] }}</a>
                                <div class="am-prow">
                                    <span><strong>{{ $item['price_formatted'] }}</strong>@if($item['has_sale'])<s>{{ $item['compare_formatted'] }}</s>@endif</span>
                                </div>
                                <button type="button" class="am-patc"
                                        data-am-atc
                                        data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
                                        data-product-id="{{ $item['numeric_id'] ?? '' }}"
                                        data-variant-id="{{ $item['variant_id'] ?? '' }}">
                                    {{ $item['in_stock'] ? 'Add to Bag' : 'Out of Stock' }}
                                </button>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- SCENE 08: The Complete Fashion Shop (Real Filterable Grid) --}}
        <section class="am-scene am-reveal" id="am-shop">
            <div class="am-wrap">
                <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:20px;">
                    <div>
                        <span class="am-eyebrow">COMPLETE CATALOG</span>
                        <h2 style="font-family:var(--am-display);font-size:clamp(32px,4.5vw,52px);font-weight:400;margin:8px 0 0;">Shop All Pieces</h2>
                    </div>
                    <span class="am-eyebrow" id="am-filter-count">{{ count($catalog) }} PIECES</span>
                </div>

                <div class="am-shop-bar">
                    <input type="search" id="am-filter-q" class="am-shop-search" placeholder="Search garments, silhouettes..." aria-label="Search products">
                    <select id="am-filter-cat" class="am-shop-select" aria-label="Filter by category">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ strtolower($cat['slug']) }}">{{ $cat['name'] }}</option>
                        @endforeach
                    </select>
                    @if(!empty($sizes))
                        <select id="am-filter-size" class="am-shop-select" aria-label="Filter by size">
                            <option value="">All Sizes</option>
                            @foreach($sizes as $sz)
                                <option value="{{ strtolower($sz) }}">{{ $sz }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="am-shop-grid">
                    @foreach($catalog as $item)
                        <article class="am-pcard"
                                 data-am-shop-card
                                 data-title="{{ $item['title'] }}"
                                 data-cat="{{ strtolower($item['category_slug']) }}"
                                 data-sizes="{{ strtolower(implode(',', $item['sizes'])) }}">
                            <a href="{{ $item['url'] }}" class="am-pmedia" style="background: {{ $item['tone'] }};">
                                @if(!empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                                @else
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#F4EFE8;font-family:var(--am-display);font-style:italic;font-size:22px;padding:14px;text-align:center;">
                                        {{ $item['category'] }}
                                    </div>
                                @endif
                                @if($item['has_sale'])
                                    <span class="am-pbadge">-{{ $item['discount_pct'] }}%</span>
                                @elseif(!$item['in_stock'])
                                    <span class="am-pbadge" style="background:#141210;">Sold Out</span>
                                @endif
                            </a>
                            <div class="am-pmeta">{{ $item['category'] }}</div>
                            <a href="{{ $item['url'] }}" class="am-ptitle">{{ $item['title'] }}</a>
                            <div class="am-prow">
                                <span><strong>{{ $item['price_formatted'] }}</strong>@if($item['has_sale'])<s>{{ $item['compare_formatted'] }}</s>@endif</span>
                                @if($item['rating'])
                                    <span style="font-size:11px;color:var(--am-muted);">★ {{ $item['rating'] }}</span>
                                @endif
                            </div>
                            @if(!empty($item['sizes']))
                                <div class="am-psizes">{{ implode(' · ', array_slice($item['sizes'], 0, 5)) }}</div>
                            @endif
                            <button type="button" class="am-patc"
                                    data-am-atc
                                    data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
                                    data-product-id="{{ $item['numeric_id'] ?? '' }}"
                                    data-variant-id="{{ $item['variant_id'] ?? '' }}"
                                    @if(!$item['in_stock']) disabled @endif>
                                {{ $item['in_stock'] ? 'Add to Bag' : 'Out of Stock' }}
                            </button>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- SCENE 09: Style With / Complete The Look --}}
        @if(count($styleWith) > 1)
            <section class="am-scene am-reveal">
                <div class="am-wrap">
                    <span class="am-eyebrow">CURATED PAIRINGS</span>
                    <h2 style="font-family:var(--am-display);font-size:clamp(30px,4vw,46px);font-weight:400;margin:8px 0 30px;">{{ $s['style_with_heading'] }}</h2>
                    <div class="am-shop-grid">
                        @foreach($styleWith as $sw)
                            <a href="{{ $sw['url'] }}" class="am-pcard">
                                <div class="am-pmedia" style="background: {{ $sw['tone'] }};">
                                    @if(!empty($sw['image']))
                                        <img src="{{ $sw['image'] }}" alt="{{ $sw['title'] }}" loading="lazy">
                                    @else
                                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#F4EFE8;font-family:var(--am-display);font-style:italic;font-size:20px;">{{ $sw['category'] }}</div>
                                    @endif
                                </div>
                                <div class="am-ptitle">{{ $sw['title'] }}</div>
                                <div class="am-prow"><strong>{{ $sw['price_formatted'] }}</strong></div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- SCENE 10: Final Editorial Moment --}}
        <section class="am-final">
            <div class="am-wrap">
                <span class="am-eyebrow" style="color:rgba(244,239,232,.7);">FINAL CHAPTER</span>
                <h2>{{ $s['final_headline'] }}</h2>
                <p>{{ $s['final_subtitle'] }}</p>
                <a href="#am-shop" class="am-btn-ink" style="background:#F4EFE8;color:#141210 !important;border-color:#F4EFE8;">
                    {{ $s['final_cta'] }}
                </a>
            </div>
        </section>

        {{-- Restrained Luxury Footer --}}
        <footer class="am-footer">
            <div class="am-wrap">
                <div class="am-footer-grid">
                    <div>
                        <div class="am-brand" style="margin-bottom:12px;">{{ $brandName }}</div>
                        <p style="font-size:13px;line-height:1.65;color:var(--am-muted);max-width:340px;">
                            Contemporary collections presented in motion. Verified storefront on K71.
                        </p>
                    </div>
                    <div>
                        <h3>Navigate</h3>
                        <ul>
                            <li><a href="#am-campaign">Campaign</a></li>
                            <li><a href="#am-runway">Runway Study</a></li>
                            <li><a href="#am-edit">Collection Edit</a></li>
                            <li><a href="#am-shop">Shop All</a></li>
                        </ul>
                    </div>
                    <div>
                        <h3>Client Care</h3>
                        <ul>
                            <li><a href="{{ route('cart.index') }}">Bag ({{ $bagCount }})</a></li>
                            <li><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">{{ auth()->check() ? 'My Orders' : 'Sign In' }}</a></li>
                            <li><a href="{{ route('pages.shipping') }}">Shipping</a></li>
                            <li><a href="{{ route('pages.refund') }}">Returns</a></li>
                        </ul>
                    </div>
                </div>
                <div style="margin-top:42px;padding-top:20px;border-top:1px solid var(--am-line);font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:var(--am-muted);">
                    © {{ date('Y') }} {{ $brandName }} · Atelier Motion
                </div>
            </div>
        </footer>
    </div>

    <div class="am-toast" id="am-toast" role="status" aria-live="polite"></div>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script defer src="{{ asset('themes/atelier-motion/js/atelier-motion.js') }}?v=1"></script>
