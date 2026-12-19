@php
    $lbService = app(\App\Services\Storefront\Themes\LibasThemeService::class);
    $lbPayload = $lbService->buildPayload(
        $vendor ?? null,
        $config ?? [],
        $products ?? null,
        $vendorCategories ?? null,
        $forceDemo ?? false
    );
    $s = $lbPayload['settings'];
    $catalog = $lbPayload['catalog'];
    $categories = $lbPayload['categories'];
    $occasions = $lbPayload['occasions'];
    $sizes = $lbPayload['sizes'];
    $priceTiers = $lbPayload['price_tiers'];
    $reviews = $lbPayload['reviews'];

    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Libas');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#lb-top';
    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = (int) collect(session('guest_cart', []))->sum('quantity');
    }
    $heroImg = $s['hero_banner_image'] ?? '';
    $heroFrame1 = $catalog[0]['image'] ?? '';
    $heroFrame2 = $catalog[1]['image'] ?? ($catalog[0]['image'] ?? '');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,500;6..96,600;6..96,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/libas/css/libas.css') }}?v=1">

<div class="lb-root"
     id="lb-top"
     style="--lb-plum: {{ $s['primary_plum'] }}; --lb-blush: {{ $s['footer_blush'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}">

    {{-- 1. Sticky Flash Sale Countdown Bar --}}
    @if(!empty($s['flash_bar_enabled']))
        <div class="lb-flash-bar" role="region" aria-label="Flash sale countdown">
            <span class="lb-flash-label">{{ $s['flash_bar_text'] }}</span>
            <div class="lb-countdown" aria-live="off">
                <div class="lb-cd-unit">
                    <span class="lb-cd-box" id="lb-cd-h">05</span>
                    <span class="lb-cd-sub">hrs</span>
                </div>
                <span class="lb-cd-sep">:</span>
                <div class="lb-cd-unit">
                    <span class="lb-cd-box" id="lb-cd-m">12</span>
                    <span class="lb-cd-sub">mins</span>
                </div>
                <span class="lb-cd-sep">:</span>
                <div class="lb-cd-unit">
                    <span class="lb-cd-box" id="lb-cd-s">40</span>
                    <span class="lb-cd-sub">secs</span>
                </div>
            </div>
        </div>
    @endif

    {{-- 2. Main Header --}}
    <header class="lb-header">
        <div class="lb-header-inner">
            <div class="lb-h-left">
                <button type="button" class="lb-h-btn" data-lb-menu-open aria-label="Open menu">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    <span class="lb-h-btn-label">MENU</span>
                </button>
                <a href="#lb-catalog" class="lb-deliver">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
                    <span><strong>Deliver to</strong> Add Location</span>
                </a>
            </div>

            <a href="{{ $storeUrl }}" class="lb-brand">{{ $brandName }}</a>

            <div class="lb-h-right">
                <button type="button" class="lb-h-btn" data-lb-search-toggle aria-label="Search">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.2" y2="16.2"/></svg>
                    <span class="lb-h-btn-label">SEARCH</span>
                </button>
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="lb-h-btn" aria-label="Account">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/></svg>
                </a>
                <a href="#lb-catalog" class="lb-h-btn" aria-label="Wishlist">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 21s-7-4.5-9.5-8.5C.5 9 2.5 5 6.5 5c2.2 0 3.7 1.1 5.5 3 1.8-1.9 3.3-3 5.5-3 4 0 6 4 4 7.5C19 16.5 12 21 12 21z"/></svg>
                </a>
                <button type="button" class="lb-h-btn lb-cart-wrap"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                        aria-label="Shopping Bag">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    <span class="lb-cart-badge" data-lb-cart-count>{{ $bagCount }}</span>
                </button>
            </div>
        </div>

        <div class="lb-deliver-mobile">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#71006A" stroke-width="2"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
            <span><strong>Deliver to</strong> Add Location</span>
        </div>

        <div class="lb-search-bar" id="lb-search-bar">
            <form class="lb-search-form" action="{{ $storeUrl }}" method="get">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search suits, kurtas, sarees, festive edits...">
                <button type="submit">Search</button>
            </form>
        </div>
    </header>

    {{-- Slide-out Drawer --}}
    <div class="lb-drawer-backdrop" id="lb-drawer-backdrop" data-lb-menu-close></div>
    <aside class="lb-drawer" id="lb-drawer" aria-label="Store navigation">
        <div class="lb-drawer-head">
            <span style="font-family: var(--lb-display); font-size: 24px; font-weight: 700;">{{ $brandName }}</span>
            <button type="button" data-lb-menu-close aria-label="Close menu" style="background:none;border:0;color:#fff;font-size:22px;">✕</button>
        </div>
        <nav class="lb-drawer-links">
            <a href="#lb-prices" data-lb-menu-close>Prices You'll Love <span>›</span></a>
            <a href="#lb-offers" data-lb-menu-close>Best Price Offers <span>›</span></a>
            <a href="#lb-categories" data-lb-menu-close>Shop By Categories <span>›</span></a>
            <a href="#lb-sizes" data-lb-menu-close>Shop By Sizes <span>›</span></a>
            <a href="#lb-catalog" data-lb-menu-close>All Styles <span>›</span></a>
            <a href="{{ route('cart.index') }}">My Bag ({{ $bagCount }}) <span>›</span></a>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">{{ auth()->check() ? 'My Orders' : 'Sign In' }} <span>›</span></a>
        </nav>
    </aside>

    {{-- 3. Full-Bleed Campaign Hero --}}
    <section class="lb-hero">
        @if($heroImg !== '')
            <img src="{{ $heroImg }}" alt="{{ $brandName }} campaign" class="lb-hero-bg">
        @endif
        <div class="lb-hero-scrim"></div>

        <div class="lb-hero-inner">
            <div class="lb-hero-models">
                <div class="lb-hero-frame">
                    @if($heroFrame1)
                        <img src="{{ $heroFrame1 }}" alt="{{ $catalog[0]['title'] ?? $brandName }}">
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#fff;font-family:var(--lb-display);font-size:28px;padding:16px;text-align:center;">Festive Edit</div>
                    @endif
                </div>
                <div class="lb-hero-frame" style="background: linear-gradient(145deg, #a2426e 0%, #5c1c46 100%);">
                    @if($heroFrame2)
                        <img src="{{ $heroFrame2 }}" alt="{{ $catalog[1]['title'] ?? $brandName }}">
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#fff;font-family:var(--lb-display);font-size:28px;padding:16px;text-align:center;">New Season</div>
                    @endif
                </div>
            </div>

            <div class="lb-hero-copy">
                <div class="lb-sale-badge">
                    <span class="lb-sale-kicker">{{ $s['hero_badge'] }}</span>
                    <span class="lb-sale-word">{{ $s['hero_headline'] }}</span>
                </div>
                <div class="lb-hero-discount">{{ $s['hero_discount'] }}</div>
                <a href="#lb-catalog" class="lb-pill-btn">{{ $s['hero_cta'] }}</a>
            </div>
        </div>
    </section>

    {{-- 4. Black Coupon Ticker Strip --}}
    <div class="lb-coupon-strip">
        <div class="lb-coupon-inner">
            <span>{{ $s['coupon_strip_1'] }}</span>
            <span style="opacity:.5">|</span>
            <span>{{ $s['coupon_strip_2'] }}</span>
        </div>
    </div>

    {{-- 5. Prices You'll Love --}}
    <section class="lb-section" id="lb-prices">
        <div class="lb-container">
            <h2 class="lb-section-title">{{ $s['prices_heading'] }}</h2>
            <div class="lb-price-tiers">
                @foreach($priceTiers as $tier)
                    <a href="#lb-catalog" class="lb-tier-card" style="background: {{ $tier['bg'] }};">
                        {{ $tier['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. Best Price Offers (Asymmetric Rounded Bento) --}}
    <section class="lb-section" id="lb-offers" style="padding-top: 8px;">
        <div class="lb-container">
            <h2 class="lb-section-title">{{ $s['offers_heading'] }}</h2>
            <div class="lb-bento">
                @foreach($occasions as $occ)
                    <a href="{{ $occ['url'] }}"
                       class="lb-bento-card {{ $occ['wide'] ? 'is-wide' : '' }}"
                       style="background: {{ $occ['bg'] }};">
                        @if(!empty($occ['image']))
                            <img src="{{ $occ['image'] }}" alt="{{ $occ['kicker'] }} {{ $occ['title'] }}" class="lb-bento-img" loading="lazy">
                        @endif
                        <div class="lb-bento-shade"></div>

                        <div class="lb-bento-top">
                            <div>
                                <div class="lb-bento-kicker">{{ $occ['kicker'] }}</div>
                                <div class="lb-bento-title">{{ $occ['title'] }}</div>
                            </div>
                            <div class="lb-bento-offer">
                                <small>{{ $occ['offer'] }}</small>
                                <strong>{{ $occ['big'] }}</strong>
                                @if(!empty($occ['sub']))
                                    <small>{{ $occ['sub'] }}</small>
                                @endif
                            </div>
                        </div>

                        <div class="lb-bento-bottom">
                            @if(!empty($occ['cta']))
                                <span class="lb-pill-btn" style="padding:10px 26px;font-size:12px;">{{ $occ['cta'] }}</span>
                            @else
                                <span class="lb-bento-arrow" aria-hidden="true">›</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. Shop By Categories (Arched Portrait Tiles) --}}
    <section class="lb-section" id="lb-categories">
        <div class="lb-container">
            <h2 class="lb-section-title">{{ $s['categories_heading'] }}</h2>
            <div class="lb-arch-grid">
                @foreach(array_slice($categories, 0, 6) as $cat)
                    <a href="#lb-catalog" class="lb-arch-card">
                        <div class="lb-arch-frame" style="background: {{ $cat['tone'] }};">
                            @if(!empty($cat['image']))
                                <img src="{{ $cat['image'] }}" alt="{{ $cat['name'] }}" loading="lazy">
                            @else
                                <div class="lb-arch-placeholder">{{ substr($cat['name'], 0, 1) }}</div>
                            @endif
                        </div>
                        <span class="lb-arch-label">{{ $cat['name'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8. Shop By Sizes (Scalloped Plum Badges) --}}
    <section class="lb-section" id="lb-sizes" style="padding-top: 8px;">
        <div class="lb-container">
            <h2 class="lb-section-title">{{ $s['sizes_heading'] }}</h2>
            <div class="lb-sizes-row">
                @foreach($sizes as $sz)
                    <a href="#lb-catalog" class="lb-size-badge">{{ $sz }}</a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 9. Live Product Catalog Grid --}}
    <section class="lb-section" id="lb-catalog">
        <div class="lb-container">
            <h2 class="lb-section-title">{{ $s['arrivals_heading'] }}</h2>
            <div class="lb-product-grid">
                @foreach($catalog as $item)
                    <article class="lb-pcard">
                        <a href="{{ $item['url'] }}" class="lb-pcard-media" style="background: {{ $item['tone'] }};">
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            @else
                                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.85);font-family:var(--lb-display);font-size:20px;padding:16px;text-align:center;">
                                    {{ $item['category'] }}
                                </div>
                            @endif
                            @if($item['has_sale'] && $item['discount_pct'] > 0)
                                <span class="lb-pcard-disc">{{ $item['discount_pct'] }}% OFF</span>
                            @endif
                        </a>
                        <a href="{{ $item['url'] }}" class="lb-pcard-title">{{ $item['title'] }}</a>
                        <div class="lb-pcard-price">
                            <strong>{{ $item['price_formatted'] }}</strong>
                            @if($item['has_sale'])
                                <s>{{ $item['compare_formatted'] }}</s>
                                <span class="lb-off">{{ $item['discount_pct'] }}% OFF</span>
                            @endif
                        </div>
                        <button type="button"
                                class="lb-atc-btn"
                                data-lb-atc
                                data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
                                data-product-id="{{ $item['numeric_id'] ?? '' }}"
                                data-variant-id="{{ $item['variant_id'] ?? '' }}">
                            {{ $item['in_stock'] ? 'Add to Bag' : 'Out of Stock' }}
                        </button>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 10. Customer Reviews (Polaroid Stacked Frames) --}}
    <section class="lb-reviews-band">
        <div class="lb-container">
            <h2 class="lb-section-title">{{ $s['reviews_heading'] }}</h2>
            <div class="lb-reviews-grid">
                @foreach($reviews as $rev)
                    <div class="lb-review-item">
                        <p class="lb-review-quote">{{ $rev['quote'] }}</p>
                        <div class="lb-polaroid-stack">
                            <div class="lb-polaroid-frame" style="background: {{ $rev['tone'] }};">
                                @if(!empty($rev['image']))
                                    <img src="{{ $rev['image'] }}" alt="Customer review look" loading="lazy">
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 11. Trust & Delivery Strip --}}
    <div class="lb-trust-strip">
        <div class="lb-trust-item">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#1c1c1c" stroke-width="1.4"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            <span>Free Express<br>Shipping</span>
        </div>
        <div class="lb-trust-item">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#1c1c1c" stroke-width="1.4"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
            <span>Pay on<br>Delivery</span>
        </div>
        <div class="lb-trust-item">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#1c1c1c" stroke-width="1.4"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8a3 3 0 0 1 6 0"/><path d="M3 12h2M19 12h2"/></svg>
            <span>Easy Returns<br>& Exchanges</span>
        </div>
    </div>

    {{-- 12. Blush Pink Signature Footer --}}
    <footer class="lb-footer">
        <div class="lb-footer-inner">
            <div>
                <h3>Contact Us</h3>
                <p style="font-size:13px;line-height:1.6;margin:0 0 16px;">
                    <strong>Contact Support</strong><br>
                    09:00 AM–07:00 PM (Monday–Saturday)
                </p>
                <h3>Discover</h3>
                <ul>
                    <li><a href="#lb-catalog">New Arrivals</a></li>
                    <li><a href="#lb-offers">Sale & Festive Offers</a></li>
                </ul>
            </div>

            <div>
                <h3>Explore More</h3>
                <ul>
                    @foreach(array_slice($categories, 0, 6) as $cat)
                        <li><a href="#lb-catalog">{{ ucwords(strtolower($cat['name'])) }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h3>Customer Experience</h3>
                <ul>
                    <li><a href="{{ route('cart.index') }}">My Bag</a></li>
                    <li><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Track Order</a></li>
                    <li><a href="#lb-sizes">Size Guide</a></li>
                    <li><a href="#lb-top">Returns & Exchanges</a></li>
                </ul>
            </div>

            <div>
                <h3>Subscribe To Get Special Discount</h3>
                <form class="lb-news-form" onsubmit="event.preventDefault(); this.reset(); return false;">
                    <input type="email" placeholder="Email Address" aria-label="Email address">
                    <button type="submit" aria-label="Subscribe">→</button>
                </form>
                <p style="font-size:12px;opacity:.9;margin-top:16px;">© {{ date('Y') }} {{ $brandName }}. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    {{-- Mobile Sticky Bottom Navigation --}}
    <nav class="lb-bottom-nav" aria-label="Mobile quick navigation">
        <a href="#lb-top" class="is-active">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
            <span>Home</span>
        </a>
        <a href="#lb-catalog">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/></svg>
            <span>New</span>
        </a>
        <a href="{{ route('cart.index') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
            <span>Bag</span>
        </a>
        <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/></svg>
            <span>Account</span>
        </a>
    </nav>

    <div class="lb-toast" id="lb-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/libas/js/libas.js') }}?v=1" defer></script>
