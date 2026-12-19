@php
    $gsService = app(\App\Services\Storefront\Themes\GiftShopThemeService::class);
    $gsPayload = $gsService->buildPayload(
        $vendor ?? null,
        $config ?? [],
        $products ?? null,
        $vendorCategories ?? null,
        $forceDemo ?? false
    );
    $s = $gsPayload['settings'];
    $viral = $gsPayload['viral'];
    $topSelling = $gsPayload['top_selling'];
    $allProducts = $gsPayload['all_products'];
    $categories = $gsPayload['categories'];
    $tickerItems = is_array($s['announcement_items'] ?? null) && !empty($s['announcement_items'])
        ? $s['announcement_items']
        : ['DISPATCH WITHIN 24 HOURS', 'FREE GIFT ON PREPAID ORDERS', 'FREE DELIVERY ON ALL ORDERS'];

    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = (int) collect(session('guest_cart', []))->sum('quantity');
    }

    $waDigits = preg_replace('/\D+/', '', (string) ($gsPayload['vendor_phone'] ?? ''));
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500;600;700&family=Libre+Baskerville:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/giftshop/css/giftshop.css') }}?v=1">

<div class="gs-root"
     style="--gs-purple: {{ $s['primary_purple'] }}; --gs-berry: {{ $s['accent_berry'] }};"
     x-data="{
        menuOpen: false,
        searchQ: '',
        activeCat: 'all',
        faqOpen: null,
        toastMsg: '',
        allItems: @js($allProducts),
        get filteredAll() {
            const q = this.searchQ.trim().toLowerCase();
            return this.allItems.filter(p => {
                const matchQ = !q || (p.title || '').toLowerCase().includes(q) || (p.category || '').toLowerCase().includes(q);
                const matchC = this.activeCat === 'all' || p.category_slug === this.activeCat;
                return matchQ && matchC;
            });
        },
        notify(msg) {
            this.toastMsg = msg;
            setTimeout(() => { if (this.toastMsg === msg) this.toastMsg = ''; }, 2400);
        }
     }">

    {{-- Top Purple Scrolling Announcement Ticker --}}
    <div class="gs-marquee" aria-label="Store announcements">
        <div class="gs-marquee-track">
            @for($copy = 0; $copy < 2; $copy++)
                @foreach($tickerItems as $msg)
                    <span class="gs-marquee-item">
                        <span>✦</span>
                        <span>{{ $msg }}</span>
                    </span>
                @endforeach
            @endfor
        </div>
    </div>

    {{-- Two-Row Sticky Header --}}
    <header class="gs-header" id="gs-top">
        <div class="gs-container">
            <div class="gs-header-row1">
                <button type="button" class="gs-icon-btn" @click="menuOpen = true" aria-label="Open menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>

                <a href="#gs-top" class="gs-wordmark">{{ $gsPayload['brand_name'] }}</a>

                <div class="gs-header-icons">
                    <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="gs-icon-btn" aria-label="Account">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/></svg>
                    </a>
                    <button type="button" class="gs-icon-btn"
                            onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                            aria-label="Shopping Bag">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                        <span class="gs-bag-badge">{{ $bagCount }}</span>
                    </button>
                </div>
            </div>

            <div class="gs-search-row">
                <div class="gs-search-box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#5b2c91" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" x-model="searchQ" placeholder="{{ $s['search_placeholder'] }}"
                           @keydown.enter="document.getElementById('gs-all')?.scrollIntoView({ behavior: 'smooth' })">
                </div>
                <a href="#gs-viral" class="gs-gift-shortcut" title="Viral Gift Collection" aria-label="Viral Gift Collection">🎁</a>
            </div>
        </div>
    </header>

    {{-- Mobile Slide Menu --}}
    <div x-show="menuOpen" x-cloak class="gs-drawer" @click.self="menuOpen = false" @keydown.escape.window="menuOpen = false">
        <nav class="gs-drawer-panel" aria-label="Gift shop menu">
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:8px;">
                <span class="gs-wordmark" style="font-size:26px;">{{ $gsPayload['brand_name'] }}</span>
                <button type="button" class="gs-icon-btn" @click="menuOpen = false" aria-label="Close menu">&times;</button>
            </div>
            <a href="#gs-viral" @click="menuOpen = false">{{ $s['viral_heading'] }}</a>
            <a href="#gs-categories" @click="menuOpen = false">{{ $s['category_heading'] }}</a>
            <a href="#gs-top-selling" @click="menuOpen = false">{{ $s['top_selling_heading'] }}</a>
            <a href="#gs-all" @click="menuOpen = false">{{ $s['all_products_heading'] }}</a>
            <a href="#gs-faq" @click="menuOpen = false">FAQ's</a>
            <a href="{{ route('wishlist.index') }}">Saved Wishlist</a>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Track Your Order</a>
        </nav>
    </div>

    {{-- Hero Banner Section --}}
    <section class="gs-hero">
        <div class="gs-container">
            <div class="gs-hero-inner">
                <div class="gs-hero-copy">
                    <h1 class="gs-hero-h1">{{ $s['hero_heading_1'] }}</h1>
                    <div class="gs-hero-pill-title">
                        <span>{{ $s['hero_heading_2'] }}</span>
                        <span class="gs-hero-heart" aria-hidden="true">♥</span>
                    </div>

                    <div class="gs-hero-badges">
                        <div class="gs-hero-badge">
                            <span style="font-size:24px;">🎁</span>
                            <span>{{ $s['hero_badge_1'] }}</span>
                        </div>
                        <div class="gs-hero-badge">
                            <span style="font-size:24px;">🤍</span>
                            <span>{{ $s['hero_badge_2'] }}</span>
                        </div>
                        <div class="gs-hero-badge">
                            <span style="font-size:24px;">🚚</span>
                            <span>{{ $s['hero_badge_3'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="gs-hero-media">
                    @if(!empty($s['hero_banner_image']))
                        <img src="{{ $s['hero_banner_image'] }}" alt="{{ $gsPayload['brand_name'] }} Personalized Gift Box">
                    @elseif(!empty($viral[0]['image']))
                        <img src="{{ $viral[0]['image'] }}" alt="{{ $viral[0]['title'] }}">
                    @else
                        <div class="gs-hero-art">
                            <div style="font-size:12px;letter-spacing:0.2em;text-transform:uppercase;opacity:0.8;">Curated Keepsakes</div>
                            <div class="gs-hero-art-name">{{ $gsPayload['brand_name'] }}</div>
                            <div style="font-size:13px;opacity:0.85;">Custom Name Boxes · Gift Hampers · Jewellery Organizers</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Section 1: Our Viral Collection --}}
    <section class="gs-section" id="gs-viral">
        <div class="gs-container">
            <h2 class="gs-section-title">{{ $s['viral_heading'] }}</h2>

            <div class="gs-viral-rail">
                @foreach($viral as $item)
                    <a href="{{ $item['url'] }}" class="gs-card">
                        <div class="gs-card-media">
                            @if(!empty($item['has_sale']))
                                <span class="gs-sale-pill">Sale</span>
                            @endif
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            @else
                                <div class="gs-gift-placeholder"><span>🎁</span></div>
                            @endif
                        </div>
                        <span class="gs-card-title">{{ $item['title'] }}</span>
                        <div class="gs-price-stack">
                            @if(!empty($item['compare_formatted']))
                                <span class="gs-price-old">{{ $item['compare_formatted'] }}</span>
                            @endif
                            <span class="gs-price-now">{{ $item['price_formatted'] }}</span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="gs-view-link-wrap">
                <a href="#gs-all" class="gs-view-link">View all</a>
            </div>
        </div>
    </section>

    {{-- Section 2: Shop By Category --}}
    <section class="gs-section" id="gs-categories">
        <div class="gs-container">
            <h2 class="gs-section-title">{{ $s['category_heading'] }}</h2>

            <div class="gs-cat-grid">
                @foreach($categories as $cat)
                    <a href="{{ $cat['url'] }}" class="gs-cat-card"
                       @if($cat['url'] === '#gs-all') @click="activeCat = '{{ $cat['slug'] === 'viral' ? 'all' : $cat['slug'] }}'" @endif>
                        <div class="gs-cat-thumb">
                            @if(!empty($cat['image']))
                                <img src="{{ $cat['image'] }}" alt="{{ $cat['name'] }}" loading="lazy">
                            @else
                                <div class="gs-gift-placeholder" style="font-size:28px;"><span>{{ $cat['emoji'] ?? '🎁' }}</span></div>
                            @endif
                        </div>
                        <span class="gs-cat-label">{{ $cat['name'] }} →</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Section 3: Top Selling Products --}}
    <section class="gs-section" id="gs-top-selling">
        <div class="gs-container">
            <h2 class="gs-section-title">{{ $s['top_selling_heading'] }}</h2>

            <div class="gs-viral-rail" x-ref="topRail">
                @foreach($topSelling as $item)
                    <a href="{{ $item['url'] }}" class="gs-card">
                        <div class="gs-card-media">
                            @if(!empty($item['has_sale']))
                                <span class="gs-sale-pill">Sale</span>
                            @endif
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            @else
                                <div class="gs-gift-placeholder"><span>✨</span></div>
                            @endif
                        </div>
                        <span class="gs-card-title">{{ $item['title'] }}</span>
                        <div class="gs-price-stack">
                            @if(!empty($item['compare_formatted']))
                                <span class="gs-price-old">{{ $item['compare_formatted'] }}</span>
                            @endif
                            <span class="gs-price-now">{{ $item['price_formatted'] }}</span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div style="display:flex;align-items:center;justify-content:center;gap:14px;margin-top:14px;font-size:12px;color:var(--gs-muted);">
                <button type="button" @click="$refs.topRail.scrollBy({ left: -240, behavior: 'smooth' })" style="background:transparent;border:0;color:var(--gs-ink);cursor:pointer;font-size:16px;" aria-label="Previous">‹</button>
                <span>1 / {{ max(1, count($topSelling)) }}</span>
                <button type="button" @click="$refs.topRail.scrollBy({ left: 240, behavior: 'smooth' })" style="background:transparent;border:0;color:var(--gs-ink);cursor:pointer;font-size:16px;" aria-label="Next">›</button>
            </div>

            <div class="gs-view-link-wrap" style="margin-top:12px;">
                <a href="#gs-all" class="gs-pill-btn gs-pill-berry">View all</a>
            </div>
        </div>
    </section>

    {{-- Section 4: All Products (with live search / category filter) --}}
    <section class="gs-section" id="gs-all">
        <div class="gs-container">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;">
                <h2 class="gs-section-title" style="margin-bottom:0 !important;">{{ $s['all_products_heading'] }}</h2>
                <button type="button" x-show="searchQ || activeCat !== 'all'" x-cloak
                        @click="searchQ = ''; activeCat = 'all'"
                        class="gs-pill-btn gs-pill-purple" style="height:34px;min-width:auto;padding:0 16px;font-size:11.5px;">
                    Reset Filter ×
                </button>
            </div>

            <div class="gs-grid-6" x-show="filteredAll.length > 0">
                <template x-for="item in filteredAll" :key="item.id">
                    <a :href="item.url" class="gs-card">
                        <div class="gs-card-media">
                            <template x-if="item.has_sale">
                                <span class="gs-sale-pill">Sale</span>
                            </template>
                            <template x-if="item.image">
                                <img :src="item.image" :alt="item.title" loading="lazy">
                            </template>
                            <template x-if="!item.image">
                                <div class="gs-gift-placeholder"><span>🎁</span></div>
                            </template>
                        </div>
                        <span class="gs-card-title" x-text="item.title"></span>
                        <div class="gs-price-stack">
                            <span class="gs-price-old" x-show="item.compare_formatted" x-text="item.compare_formatted"></span>
                            <span class="gs-price-now" x-text="item.price_formatted"></span>
                        </div>
                    </a>
                </template>
            </div>

            <div x-show="filteredAll.length === 0" x-cloak style="text-align:center;padding:36px;background:#fff;border-radius:16px;">
                <p style="font-size:14px;color:var(--gs-muted);">No matching gifts found.</p>
            </div>

            <div class="gs-view-link-wrap">
                <a href="#gs-top" class="gs-pill-btn gs-pill-purple">View all</a>
            </div>
        </div>
    </section>

    {{-- Section 5: FAQ's Accordion --}}
    <section class="gs-section" id="gs-faq">
        <div class="gs-container">
            <h2 class="gs-section-title" style="text-align:center;">FAQ's</h2>

            <div class="gs-faq-wrap">
                @foreach([
                    ['♡', 'Why Choose Us?', 'Every hamper and gift box is carefully checked, packed cleanly, and dispatched straight from ' . $gsPayload['brand_name'] . ' on K71 Marketplace.'],
                    ['🏷️', 'Why Prepaid?', 'Prepaid orders allow faster dispatch handling and smoother delivery verification without cash-on-delivery delays.'],
                    ['🚚', 'Shipping', 'We dispatch quickly once your order and personalization note are confirmed, with live order tracking inside your K71 account.'],
                    ['↩', 'Returns or Exchanges', 'If an item arrives damaged or incorrect, contact support through your K71 order page for prompt resolution.'],
                ] as $idx => $faq)
                    <div class="gs-faq-item">
                        <button type="button" class="gs-faq-btn" @click="faqOpen = (faqOpen === {{ $idx }} ? null : {{ $idx }})">
                            <span style="display:inline-flex;align-items:center;gap:10px;">
                                <span>{{ $faq[0] }}</span>
                                <span>{{ $faq[1] }}</span>
                            </span>
                            <span x-text="faqOpen === {{ $idx }} ? '⌃' : '⌄'">⌄</span>
                        </button>
                        <div class="gs-faq-ans" x-show="faqOpen === {{ $idx }}" x-cloak>{{ $faq[2] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Deep Plum Footer --}}
    <footer class="gs-footer">
        <div class="gs-container">
            <div class="gs-footer-logo">{{ $gsPayload['brand_name'] }}</div>

            <div class="gs-footer-cols">
                <div>
                    <h3 class="gs-footer-h">Connect with us</h3>
                    <ul class="gs-footer-links">
                        @if($waDigits)
                            <li><a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener">Text (WhatsApp)</a></li>
                        @endif
                        <li><a href="{{ route('pages.contact') }}">Contact Store</a></li>
                        <li><a href="{{ route('wishlist.index') }}">Saved Wishlist</a></li>
                        <li><a href="{{ route('cart.index') }}">Shopping Bag</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="gs-footer-h">Order Support</h3>
                    <ul class="gs-footer-links">
                        <li><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Track your order</a></li>
                        <li><a href="{{ route('pages.refund') }}">Returns / Exchange Policy</a></li>
                        <li><a href="{{ route('pages.shipping') }}">Shipping Policy</a></li>
                        <li><a href="{{ route('pages.terms') }}">Terms of Service</a></li>
                        <li><a href="#gs-faq">FAQ's</a></li>
                    </ul>
                </div>
            </div>

            <div class="gs-footer-bottom">
                &copy; {{ date('Y') }} {{ strtoupper($gsPayload['brand_name']) }}. All Rights Reserved.
            </div>
        </div>
    </footer>

    {{-- Floating WhatsApp Shortcut (only when vendor phone configured) --}}
    @if($waDigits)
        <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener" class="gs-wa-fab" aria-label="Chat on WhatsApp">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.66 15l-1.2 4.38 4.49-1.18A10 10 0 1 0 12 2Zm5.6 14.18c-.24.67-1.4 1.28-1.93 1.36-.5.07-1.13.1-1.83-.12-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.94-4.38-.15-.2-1.18-1.57-1.18-2.99 0-1.42.74-2.12 1-2.41.26-.29.57-.36.76-.36h.55c.17 0 .4-.07.62.47.24.57.82 1.98.89 2.12.07.14.12.31.02.5-.1.19-.14.31-.29.48-.14.17-.3.38-.43.51-.14.14-.29.29-.12.57.17.29.74 1.22 1.6 1.98 1.1.98 2.02 1.28 2.31 1.43.29.14.45.12.62-.07.17-.19.71-.83.9-1.12.19-.29.38-.24.64-.14.26.1 1.66.78 1.95.92.29.14.48.21.55.33.07.12.07.69-.17 1.36Z"/></svg>
        </a>
    @endif

    <div x-show="toastMsg" x-cloak class="gs-toast" x-text="toastMsg" role="status"></div>
</div>
