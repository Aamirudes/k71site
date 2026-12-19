@php
    $tgService = app(\App\Services\Storefront\Themes\TechGalaxyThemeService::class);
    $tgPayload = $tgService->buildPayload(
        $vendor ?? null,
        $config ?? [],
        $products ?? null,
        $vendorCategories ?? null,
        $vendorReviews ?? null,
        $forceDemo ?? false
    );
    $s = $tgPayload['settings'];
    $catalog = $tgPayload['catalog'];
    $heroProd = $tgPayload['hero_product'];
    $featured = $tgPayload['featured'];
    $deals = $tgPayload['deals'];
    $categories = $tgPayload['categories'];
    $reviews = $tgPayload['reviews'];
    $defaultDark = ($s['default_mode'] ?? 'dark') !== 'light';

    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = (int) collect(session('guest_cart', []))->sum('quantity');
    }

    $headlineWords = preg_split('/,\s*/', (string) $s['hero_headline'], 2);
    $hl1 = trim($headlineWords[0] ?? 'THE FUTURE');
    $hl2 = trim($headlineWords[1] ?? '');
    if ($hl2 === '') {
        $hlParts = explode(' ', (string) $s['hero_headline']);
        $mid = (int) ceil(count($hlParts) / 2);
        $hl1 = implode(' ', array_slice($hlParts, 0, $mid));
        $hl2 = implode(' ', array_slice($hlParts, $mid));
    }
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/tech-galaxy/css/tech-galaxy.css') }}?v=2">

<div class="tg-root {{ $defaultDark ? '' : 'tg-light' }}"
     data-accent="{{ $s['accent_color'] }}"
     data-intensity="{{ $s['animation_intensity'] }}"
     style="--tg-accent: {{ $s['accent_color'] }}; --tg-accent-soft: color-mix(in srgb, {{ $s['accent_color'] }} 16%, transparent); --tg-accent-glow: color-mix(in srgb, {{ $s['accent_color'] }} 36%, transparent);"
     :class="lightMode ? 'tg-light' : ''"
     x-data="{
        lightMode: {{ $defaultDark ? 'false' : 'true' }},
        mobileMenu: false,
        searchOpen: false,
        searchQ: '',
        activeCat: 'all',
        sortBy: 'featured',
        inStockOnly: false,
        heroVariantId: '{{ $heroProd['variant_id'] ?? '' }}',
        heroPrice: '{{ $heroProd['price_formatted'] ?? '' }}',
        toastMsg: '',
        addingId: null,
        catalog: @js($catalog),

        init() {
            const saved = localStorage.getItem('k71_tg_mode');
            if (saved === 'light' || saved === 'dark') {
                this.lightMode = (saved === 'light');
            }
            this.$nextTick(() => {
                if (typeof window.tgSyncUniverseMode === 'function') window.tgSyncUniverseMode();
            });
        },

        toggleMode() {
            this.lightMode = !this.lightMode;
            localStorage.setItem('k71_tg_mode', this.lightMode ? 'light' : 'dark');
            this.$nextTick(() => {
                if (typeof window.tgSyncUniverseMode === 'function') window.tgSyncUniverseMode();
            });
        },

        toast(msg) {
            this.toastMsg = msg;
            setTimeout(() => { if (this.toastMsg === msg) this.toastMsg = ''; }, 2600);
        },

        get filteredCatalog() {
            let list = [...this.catalog];
            const q = this.searchQ.trim().toLowerCase();
            if (q) {
                list = list.filter(p => (p.title || '').toLowerCase().includes(q) || (p.category || '').toLowerCase().includes(q));
            }
            if (this.activeCat !== 'all') {
                list = list.filter(p => p.category_slug === this.activeCat);
            }
            if (this.inStockOnly) {
                list = list.filter(p => p.in_stock);
            }
            if (this.sortBy === 'low') list.sort((a, b) => a.price_paise - b.price_paise);
            else if (this.sortBy === 'high') list.sort((a, b) => b.price_paise - a.price_paise);
            return list;
        },

        async addCart(productId, variantId = null, isDemo = false) {
            if (isDemo || !productId) {
                this.toast('Preview mode — connect real products to enable checkout');
                return;
            }
            if (this.addingId === productId) return;
            this.addingId = productId;
            try {
                const res = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ product_id: productId, variant_id: variantId || null, quantity: 1 })
                });
                const d = await res.json();
                if (d && d.success) {
                    this.toast('Added to Bag');
                    if (typeof window.openK71Cart === 'function') window.openK71Cart();
                    else window.location.href = '{{ route('cart.index') }}';
                } else {
                    this.toast(d?.message || 'Unable to add item');
                }
            } catch (e) {
                this.toast('Connection error — please retry');
            } finally {
                this.addingId = null;
            }
        },

        async toggleWish(productId, isDemo = false) {
            if (isDemo || !productId) {
                this.toast('Wishlist preview active');
                return;
            }
            try {
                const res = await fetch('{{ route('wishlist.toggle') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ product_id: productId })
                });
                const d = await res.json();
                if (d && d.success) this.toast(d.action === 'added' ? 'Saved to Wishlist' : 'Removed from Wishlist');
                else this.toast('Sign in to save items');
            } catch (e) {
                this.toast('Unable to update wishlist');
            }
        }
     }">

    {{-- Unified Fixed Three.js Orbital Universe + WebGL Fallback --}}
    <div class="tg-universe-wrap" aria-hidden="true">
        <canvas id="tg-universe-canvas"></canvas>
        <div class="tg-fallback-orbits">
            <span class="tg-fallback-ring tg-fallback-ring--1"></span>
            <span class="tg-fallback-ring tg-fallback-ring--2"></span>
            <span class="tg-fallback-ring tg-fallback-ring--3"></span>
        </div>
    </div>

    {{-- Sticky Frosted Navigation Header --}}
    <header class="tg-header">
        <div class="tg-container tg-header-inner">
            <a href="#tg-hero" class="tg-brand" aria-label="{{ $tgPayload['brand_name'] }} Home">
                <span class="tg-brand-mark">
                    @if(!empty($tgPayload['vendor_logo']))
                        <img src="{{ $tgPayload['vendor_logo'] }}" alt="">
                    @else
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2"><circle cx="12" cy="12" r="4"/><ellipse cx="12" cy="12" rx="10" ry="4.5" transform="rotate(-25 12 12)"/></svg>
                    @endif
                </span>
                <span>{{ $tgPayload['brand_name'] }}</span>
            </a>

            <nav class="tg-nav" aria-label="Store navigation">
                <a href="#tg-reveal">Flagship</a>
                <a href="#tg-galaxy">Categories</a>
                <a href="#tg-story">Architecture</a>
                <a href="#tg-constellation">Featured</a>
                <a href="#tg-discovery">Catalog</a>
            </nav>

            <div class="tg-header-actions">
                <button type="button" class="tg-icon-btn" @click="searchOpen = !searchOpen; $nextTick(() => $refs.tgHeaderSearch?.focus())" aria-label="Search products">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </button>
                <button type="button" class="tg-icon-btn" @click="toggleMode()" aria-label="Toggle dark or light appearance">
                    <span x-show="!lightMode" style="font-size:13px;">☾</span>
                    <span x-show="lightMode" x-cloak style="font-size:13px;">☀</span>
                </button>
                <a href="{{ route('wishlist.index') }}" class="tg-icon-btn" style="display:none;" :style="window.innerWidth >= 640 ? 'display:inline-flex' : 'display:none'" aria-label="Wishlist">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-4.5-9-9.5C1.5 7.7 4.4 4.5 8 4.5c2 0 3.4 1 4 2.2.6-1.2 2-2.2 4-2.2 3.6 0 6.5 3.2 5 7-2 5-9 9.5-9 9.5Z"/></svg>
                </a>
                <button type="button" class="tg-bag-btn"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                        aria-label="Open shopping bag">
                    <span>Bag</span>
                    <span class="tg-badge-count">{{ $bagCount }}</span>
                </button>
                <button type="button" class="tg-icon-btn" style="display:inline-flex;" @click="mobileMenu = true" aria-label="Open menu">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
                </button>
            </div>
        </div>
    </header>

    {{-- Expandable Quick Search Bar --}}
    <div x-show="searchOpen" x-cloak style="position:sticky;top:64px;z-index:39;padding:12px 18px;border-bottom:1px solid var(--tg-line);background:var(--tg-surface-solid);backdrop-filter:blur(12px);">
        <div class="tg-container" style="display:flex;gap:10px;align-items:center;padding:0;">
            <input x-ref="tgHeaderSearch" type="search" x-model="searchQ" class="tg-input" style="max-width:none;flex:1;"
                   placeholder="Search devices, audio, wearables, accessories..."
                   @keydown.enter="searchOpen = false; document.getElementById('tg-discovery')?.scrollIntoView({behavior:'smooth'})">
            <button type="button" class="tg-btn tg-btn-primary" style="min-height:42px;padding:0 18px;"
                    @click="searchOpen = false; document.getElementById('tg-discovery')?.scrollIntoView({behavior:'smooth'})">Go</button>
        </div>
    </div>

    {{-- Mobile Slide-Over Menu --}}
    <div x-show="mobileMenu" x-cloak class="tg-mobile-drawer" @click.self="mobileMenu = false" @keydown.escape.window="mobileMenu = false">
        <div class="tg-mobile-panel" role="dialog" aria-label="Navigation menu">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <span class="tg-mono" style="font-size:11px;letter-spacing:0.18em;color:var(--tg-muted);text-transform:uppercase;">Menu</span>
                <button type="button" class="tg-icon-btn" @click="mobileMenu = false" aria-label="Close menu">&times;</button>
            </div>
            <a href="#tg-reveal" @click="mobileMenu = false">Flagship Reveal</a>
            <a href="#tg-galaxy" @click="mobileMenu = false">Product Galaxy</a>
            <a href="#tg-story" @click="mobileMenu = false">Product Story</a>
            <a href="#tg-constellation" @click="mobileMenu = false">Featured Collection</a>
            <a href="#tg-discovery" @click="mobileMenu = false">Shop Catalog</a>
            <a href="{{ route('wishlist.index') }}">Saved Wishlist</a>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">{{ auth()->check() ? 'My Orders' : 'Sign In' }}</a>
        </div>
    </div>

    {{-- SCENE 01 — THE DIGITAL UNIVERSE --}}
    <section id="tg-hero" class="tg-hero">
        <div class="tg-container">
            <div class="tg-hero-grid">
                <div>
                    <span class="tg-eyebrow tg-hero-animate">
                        <span class="tg-eyebrow-dot"></span>
                        <span>{{ $s['eyebrow'] }}</span>
                    </span>

                    <h1 class="tg-hero-title tg-hero-animate">
                        <span class="tg-hero-line">{{ $hl1 }}@if($hl2 && str_contains($s['hero_headline'], ',')),@endif</span>
                        @if($hl2)
                            <span class="tg-hero-line" style="color:var(--tg-muted);">{{ $hl2 }}</span>
                        @endif
                    </h1>

                    <p class="tg-hero-sub tg-hero-animate">{{ $s['hero_subheadline'] }}</p>

                    <div class="tg-hero-ctas tg-hero-animate">
                        <a href="#tg-discovery" class="tg-btn tg-btn-primary">{{ $s['hero_cta_primary'] }}</a>
                        <a href="#tg-constellation" class="tg-btn tg-btn-ghost">{{ $s['hero_cta_secondary'] }}</a>
                    </div>

                    <div class="tg-scroll-cue tg-hero-animate">
                        <span class="tg-scroll-line"></span>
                        <span>Scroll to enter orbit</span>
                    </div>
                </div>

                <div class="tg-hero-stage tg-hero-animate">
                    <div class="tg-hero-halo" aria-hidden="true"></div>
                    <div class="tg-hero-frame">
                        @php $heroVisual = $heroProd['hero_override_image'] ?? ($heroProd['image'] ?? ''); @endphp
                        @if(!empty($heroVisual))
                            <img src="{{ $heroVisual }}" alt="{{ $heroProd['title'] ?? $tgPayload['brand_name'] }}">
                        @else
                            <div class="tg-device-art">
                                <svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <circle cx="60" cy="60" r="36" opacity="0.45"/>
                                    <ellipse cx="60" cy="60" rx="52" ry="18" transform="rotate(-24 60 60)" stroke="{{ $s['accent_color'] }}"/>
                                    <rect x="44" y="34" width="32" height="52" rx="8"/>
                                    <circle cx="60" cy="76" r="2.4" fill="currentColor"/>
                                </svg>
                                <span>{{ $heroProd['title'] ?? 'Flagship Hardware' }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SCENE 02 — THE HERO PRODUCT REVEAL --}}
    @if($heroProd)
        <section id="tg-reveal" class="tg-scene">
            <div class="tg-container">
                <div class="tg-reveal-card" data-tg-reveal>
                    <div class="tg-reveal-media">
                        @if(!empty($heroProd['image']))
                            <img src="{{ $heroProd['image'] }}" alt="{{ $heroProd['title'] }}" loading="lazy">
                        @else
                            <div class="tg-device-art">
                                <svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path d="M28 64a32 32 0 1 1 64 0"/>
                                    <rect x="22" y="60" width="14" height="28" rx="6"/>
                                    <rect x="84" y="60" width="14" height="28" rx="6"/>
                                </svg>
                                <span>{{ $heroProd['category'] }}</span>
                            </div>
                        @endif
                    </div>

                    <div>
                        <span class="tg-eyebrow">
                            <span class="tg-eyebrow-dot"></span>
                            <span>Scene 02 · Featured Spotlight</span>
                        </span>

                        <h2 class="tg-section-title" style="margin-top:12px;">{{ $heroProd['title'] }}</h2>

                        <div class="tg-price-row">
                            <span class="tg-price-now" x-text="heroPrice || @js($heroProd['price_formatted'])">{{ $heroProd['price_formatted'] }}</span>
                            @if(!empty($heroProd['compare_formatted']))
                                <span class="tg-price-old">{{ $heroProd['compare_formatted'] }}</span>
                                <span class="tg-discount-tag">Save {{ $heroProd['discount_pct'] }}%</span>
                            @endif
                        </div>

                        <p class="tg-mono" style="margin-top:10px;font-size:11px;color:{{ $heroProd['in_stock'] ? '#34d399' : '#f87171' }};letter-spacing:0.12em;text-transform:uppercase;">
                            {{ $heroProd['in_stock'] ? 'In Stock · Ready to Dispatch' : 'Currently Out of Stock' }}
                            @if(!empty($heroProd['review_count']))
                                &nbsp;·&nbsp; ★ {{ $heroProd['rating'] }} ({{ $heroProd['review_count'] }})
                            @endif
                        </p>

                        @if(!empty($heroProd['description']))
                            <p class="tg-section-sub" style="margin-top:14px;">{{ Str::limit($heroProd['description'], 200) }}</p>
                        @endif

                        @if(!empty($heroProd['variants']))
                            <div class="tg-variant-list" aria-label="Product variants">
                                @foreach($heroProd['variants'] as $v)
                                    <button type="button" class="tg-chip"
                                            :class="{ 'is-active': heroVariantId == '{{ $v['id'] }}' }"
                                            @click="heroVariantId = '{{ $v['id'] }}'; heroPrice = @js($v['price_formatted'])"
                                            @if($v['stock'] <= 0) disabled @endif>
                                        {{ $v['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        @elseif(!empty($heroProd['specs']))
                            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:16px;">
                                @foreach($heroProd['specs'] as $sp)
                                    <span class="tg-discount-tag">{{ $sp }}</span>
                                @endforeach
                            </div>
                        @endif

                        <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:26px;">
                            <button type="button" class="tg-btn tg-btn-accent"
                                    @click="addCart({{ $heroProd['numeric_id'] ?: 'null' }}, heroVariantId, {{ $heroProd['is_demo'] ? 'true' : 'false' }})"
                                    @if(!$heroProd['in_stock']) disabled @endif>
                                Add to Cart
                            </button>
                            <a href="{{ $heroProd['url'] }}" class="tg-btn tg-btn-ghost">View Details →</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- SCENE 03 — ENTER THE PRODUCT GALAXY (Category Universe) --}}
    @if(!empty($categories))
        <section id="tg-galaxy" class="tg-scene">
            <div class="tg-container">
                <div class="tg-section-head" data-tg-reveal>
                    <span class="tg-eyebrow"><span class="tg-eyebrow-dot"></span><span>Scene 03 · Product Galaxy</span></span>
                    <h2 class="tg-section-title">Explore by category.</h2>
                    <p class="tg-section-sub">Navigate real departments inside {{ $tgPayload['brand_name'] }}. Swipe across destinations on mobile.</p>
                </div>

                <div class="tg-galaxy-rail">
                    @foreach($categories as $idx => $cat)
                        <a href="{{ $cat['url'] }}" class="tg-cat-orb" data-tg-reveal
                           @if($cat['url'] === '#tg-discovery') @click="activeCat = '{{ $cat['slug'] }}'" @endif>
                            <div class="tg-cat-thumb">
                                @if(!empty($cat['image']))
                                    <img src="{{ $cat['image'] }}" alt="{{ $cat['name'] }}" loading="lazy">
                                @else
                                    <div class="tg-device-art" style="padding:14px;">
                                        <span class="tg-mono" style="font-size:18px;font-weight:700;color:var(--tg-ink);">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    </div>
                                @endif
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;">
                                <h3 style="font-size:16px;font-weight:600;">{{ $cat['name'] }}</h3>
                                <span class="tg-mono" style="font-size:11px;color:var(--tg-muted);">{{ $cat['count'] }} items</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- SCENE 04 — SCROLL-DRIVEN PRODUCT STORY --}}
    <section id="tg-story" class="tg-scene">
        <div class="tg-container">
            <div class="tg-story-grid">
                <div class="tg-story-visual" data-tg-reveal>
                    <span class="tg-wave-ring" aria-hidden="true"></span>
                    <span class="tg-wave-ring tg-wave-ring--2" aria-hidden="true"></span>
                    <span class="tg-wave-ring tg-wave-ring--3" aria-hidden="true"></span>
                    @if(!empty($heroProd['image']))
                        <img src="{{ $heroProd['image'] }}" alt="{{ $heroProd['title'] }}" loading="lazy">
                    @else
                        <div class="tg-device-art" style="position:relative;z-index:2;">
                            <svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="60" cy="60" r="24"/>
                                <circle cx="60" cy="60" r="40" stroke-dasharray="4 6" stroke="{{ $s['accent_color'] }}"/>
                                <circle cx="60" cy="60" r="5" fill="{{ $s['accent_color'] }}"/>
                            </svg>
                            <span>Signal Architecture</span>
                        </div>
                    @endif
                </div>

                <div>
                    <div class="tg-section-head" data-tg-reveal style="margin-bottom:24px;">
                        <span class="tg-eyebrow"><span class="tg-eyebrow-dot"></span><span>Scene 04 · {{ $s['story_kicker'] }}</span></span>
                        <h2 class="tg-section-title">{{ $s['story_heading'] }}</h2>
                    </div>

                    <div class="tg-story-steps">
                        @foreach([
                            ['01', $s['story_point_1_title'], $s['story_point_1_body']],
                            ['02', $s['story_point_2_title'], $s['story_point_2_body']],
                            ['03', $s['story_point_3_title'], $s['story_point_3_body']],
                        ] as $beat)
                            <div class="tg-story-step" data-tg-reveal>
                                <span class="tg-step-num">STAGE {{ $beat[0] }}</span>
                                <h3 style="font-size:18px;font-weight:600;margin-bottom:6px;">{{ $beat[1] }}</h3>
                                <p style="font-size:13.5px;line-height:1.6;color:var(--tg-muted);">{{ $beat[2] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SCENE 05 — THE BESTSELLER CONSTELLATION (Asymmetric Composition) --}}
    <section id="tg-constellation" class="tg-scene">
        <div class="tg-container">
            <div class="tg-section-head" data-tg-reveal>
                <span class="tg-eyebrow"><span class="tg-eyebrow-dot"></span><span>Scene 05 · Featured Constellation</span></span>
                <h2 class="tg-section-title">Built to stand apart.</h2>
                <p class="tg-section-sub">Curated standout products from {{ $tgPayload['brand_name'] }} with instant cart and wishlist actions.</p>
            </div>

            <div class="tg-constellation">
                @foreach($featured as $idx => $item)
                    <article class="tg-tile {{ $idx === 0 ? 'tg-constellation-lead' : '' }}" data-tg-reveal>
                        <a href="{{ $item['url'] }}" class="tg-tile-media">
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            @else
                                <div class="tg-device-art">
                                    <span>{{ $item['category'] }}</span>
                                </div>
                            @endif
                        </a>
                        <div class="tg-tile-body">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span class="tg-tile-cat">{{ $item['category'] }}</span>
                                <button type="button" @click="toggleWish({{ $item['numeric_id'] ?: 'null' }}, {{ $item['is_demo'] ? 'true' : 'false' }})"
                                        style="background:transparent;border:0;color:var(--tg-muted);cursor:pointer;font-size:15px;" aria-label="Save to wishlist">♡</button>
                            </div>
                            <a href="{{ $item['url'] }}" class="tg-tile-title">{{ $item['title'] }}</a>
                            <div class="tg-tile-foot">
                                <div style="display:flex;align-items:baseline;gap:8px;">
                                    <span class="tg-mono" style="font-size:14px;font-weight:700;">{{ $item['price_formatted'] }}</span>
                                    @if(!empty($item['compare_formatted']))
                                        <span class="tg-mono" style="font-size:11px;color:var(--tg-muted);text-decoration:line-through;">{{ $item['compare_formatted'] }}</span>
                                    @endif
                                </div>
                                <button type="button" class="tg-mini-add"
                                        @click="addCart({{ $item['numeric_id'] ?: 'null' }}, {{ $item['variant_id'] ?: 'null' }}, {{ $item['is_demo'] ? 'true' : 'false' }})"
                                        @if(!$item['in_stock']) disabled @endif>
                                    {{ $item['in_stock'] ? 'Add +' : 'Out' }}
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SCENE 06 — CHOOSE YOUR NEXT UPGRADE (Functional Discovery) --}}
    <section id="tg-discovery" class="tg-scene">
        <div class="tg-container">
            <div class="tg-section-head" data-tg-reveal>
                <span class="tg-eyebrow"><span class="tg-eyebrow-dot"></span><span>Scene 06 · Discovery</span></span>
                <h2 class="tg-section-title">Choose your next upgrade.</h2>
            </div>

            <div class="tg-controls">
                <input type="search" x-model="searchQ" class="tg-input" placeholder="Search by product name or category..." aria-label="Search catalog">
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <select x-model="activeCat" class="tg-select" aria-label="Filter category">
                        <option value="all">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat['slug'] }}">{{ $cat['name'] }}</option>
                        @endforeach
                    </select>
                    <select x-model="sortBy" class="tg-select" aria-label="Sort products">
                        <option value="featured">Featured</option>
                        <option value="low">Price: Low to High</option>
                        <option value="high">Price: High to Low</option>
                    </select>
                    <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:var(--tg-muted);cursor:pointer;padding:0 6px;">
                        <input type="checkbox" x-model="inStockOnly">
                        <span>In stock</span>
                    </label>
                </div>
            </div>

            <div class="tg-catalog-grid" x-show="filteredCatalog.length > 0">
                <template x-for="prod in filteredCatalog" :key="prod.id">
                    <article class="tg-tile">
                        <a :href="prod.url" class="tg-tile-media">
                            <template x-if="prod.image">
                                <img :src="prod.image" :alt="prod.title" loading="lazy">
                            </template>
                            <template x-if="!prod.image">
                                <div class="tg-device-art"><span x-text="prod.category"></span></div>
                            </template>
                        </a>
                        <div class="tg-tile-body">
                            <span class="tg-tile-cat" x-text="prod.category"></span>
                            <a :href="prod.url" class="tg-tile-title" style="font-size:14.5px;" x-text="prod.title"></a>
                            <div class="tg-tile-foot">
                                <span class="tg-mono" style="font-size:13px;font-weight:700;" x-text="prod.price_formatted"></span>
                                <button type="button" class="tg-mini-add" @click="addCart(prod.numeric_id, prod.variant_id, prod.is_demo)" :disabled="!prod.in_stock" x-text="prod.in_stock ? 'Add +' : 'Out'"></button>
                            </div>
                        </div>
                    </article>
                </template>
            </div>

            <div x-show="filteredCatalog.length === 0" x-cloak
                 style="padding:42px 24px;text-align:center;border-radius:var(--tg-radius-md);border:1px solid var(--tg-line);background:var(--tg-surface);">
                <p style="color:var(--tg-muted);font-size:14px;margin-bottom:14px;">No products match your current filter.</p>
                <button type="button" class="tg-btn tg-btn-ghost" @click="searchQ = ''; activeCat = 'all'; inStockOnly = false;">Clear Filters</button>
            </div>
        </div>
    </section>

    {{-- SCENE 07 — LIMITED DEALS (Real Discounts Only) --}}
    @if(!empty($deals))
        <section id="tg-deals" class="tg-scene">
            <div class="tg-container">
                <div class="tg-section-head" data-tg-reveal>
                    <span class="tg-eyebrow"><span class="tg-eyebrow-dot"></span><span>Scene 07 · Verified Offers</span></span>
                    <h2 class="tg-section-title">{{ $s['deals_heading'] }}</h2>
                    <p class="tg-section-sub">Active price reductions directly from {{ $tgPayload['brand_name'] }}'s listed inventory.</p>
                </div>

                <div class="tg-deals-grid">
                    @foreach($deals as $deal)
                        <article class="tg-tile" data-tg-reveal>
                            <a href="{{ $deal['url'] }}" class="tg-tile-media">
                                @if(!empty($deal['image']))
                                    <img src="{{ $deal['image'] }}" alt="{{ $deal['title'] }}" loading="lazy">
                                @else
                                    <div class="tg-device-art"><span>-{{ $deal['discount_pct'] }}%</span></div>
                                @endif
                            </a>
                            <div class="tg-tile-body">
                                <div style="display:flex;justify-content:space-between;align-items:center;">
                                    <span class="tg-discount-tag">{{ $deal['discount_pct'] }}% OFF</span>
                                    <span class="tg-tile-cat">{{ $deal['category'] }}</span>
                                </div>
                                <a href="{{ $deal['url'] }}" class="tg-tile-title">{{ $deal['title'] }}</a>
                                <div class="tg-tile-foot">
                                    <div style="display:flex;align-items:baseline;gap:8px;">
                                        <span class="tg-mono" style="font-size:15px;font-weight:700;">{{ $deal['price_formatted'] }}</span>
                                        <span class="tg-mono" style="font-size:11px;color:var(--tg-muted);text-decoration:line-through;">{{ $deal['compare_formatted'] }}</span>
                                    </div>
                                    <a href="{{ $deal['url'] }}" class="tg-mini-add" style="display:inline-flex;align-items:center;">View</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- SCENE 08 — TRUST & PRODUCT CONFIDENCE --}}
    <section id="tg-trust" class="tg-scene" style="padding-top:32px;">
        <div class="tg-container">
            <div class="tg-trust-grid" data-tg-reveal>
                <div class="tg-trust-card">
                    <h3>Direct Store Dispatch</h3>
                    <p>Orders fulfilled straight from {{ $tgPayload['brand_name'] }}{{ $tgPayload['vendor_city'] ? ' in ' . $tgPayload['vendor_city'] : '' }}.</p>
                </div>
                <div class="tg-trust-card">
                    <h3>Verified Checkout</h3>
                    <p>Protected cart, server-validated inventory, and live order tracking inside K71.</p>
                </div>
                <div class="tg-trust-card">
                    <h3>Transparent Pricing</h3>
                    <p>Real configured variants, live stock updates, and genuine store offers only.</p>
                </div>
                <div class="tg-trust-card">
                    <h3>Customer Support</h3>
                    <p>Track deliveries and reach support directly through your K71 account orders.</p>
                </div>
            </div>

            @if(!empty($reviews))
                <div class="tg-deals-grid" style="margin-top:22px;">
                    @foreach($reviews as $rev)
                        <div class="tg-trust-card" data-tg-reveal>
                            <div style="color:#f59e0b;font-size:12px;letter-spacing:2px;margin-bottom:8px;">{{ str_repeat('★', $rev['rating']) }}</div>
                            <p style="color:var(--tg-ink-soft);margin-bottom:10px;">&ldquo;{{ Str::limit($rev['comment'], 160) }}&rdquo;</p>
                            <div class="tg-mono" style="font-size:10px;color:var(--tg-muted);text-transform:uppercase;letter-spacing:0.1em;">
                                {{ $rev['author'] }} @if($rev['product_title']) · {{ $rev['product_title'] }} @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- SCENE 09 — FINAL IMMERSIVE MOMENT --}}
    <section class="tg-finale">
        <div class="tg-container" data-tg-reveal>
            <span class="tg-eyebrow" style="justify-content:center;"><span class="tg-eyebrow-dot"></span><span>{{ $tgPayload['brand_name'] }}</span></span>
            <h2 class="tg-section-title" style="max-width:760px;margin:16px auto 0;font-size:clamp(2rem,5.8vw,4.2rem);">
                {{ $s['final_headline'] }}
            </h2>
            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:28px;">
                <a href="#tg-discovery" class="tg-btn tg-btn-accent">Explore All Products</a>
                <a href="#tg-hero" class="tg-btn tg-btn-ghost">Back to Orbit ↑</a>
            </div>
        </div>
    </section>

    {{-- Storefront Footer --}}
    <footer class="tg-footer">
        <div class="tg-container">
            <div class="tg-footer-grid">
                <div>
                    <div class="tg-brand" style="margin-bottom:10px;"><span>{{ $tgPayload['brand_name'] }}</span></div>
                    <p style="font-size:13px;line-height:1.6;color:var(--tg-muted);max-width:300px;">
                        Official storefront powered by K71 Marketplace.
                    </p>
                </div>
                <div>
                    <div class="tg-footer-title">Explore</div>
                    <ul class="tg-footer-links">
                        <li><a href="#tg-reveal">Flagship Spotlight</a></li>
                        <li><a href="#tg-galaxy">Categories</a></li>
                        <li><a href="#tg-constellation">Featured</a></li>
                        <li><a href="#tg-discovery">Catalog</a></li>
                    </ul>
                </div>
                <div>
                    <div class="tg-footer-title">Account</div>
                    <ul class="tg-footer-links">
                        <li><a href="{{ route('cart.index') }}">Shopping Bag</a></li>
                        <li><a href="{{ route('wishlist.index') }}">Saved Wishlist</a></li>
                        <li><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">{{ auth()->check() ? 'Orders' : 'Sign In' }}</a></li>
                    </ul>
                </div>
                <div>
                    <div class="tg-footer-title">Policies</div>
                    <ul class="tg-footer-links">
                        <li><a href="{{ route('pages.shipping') }}">Shipping Policy</a></li>
                        <li><a href="{{ route('pages.refund') }}">Returns & Refunds</a></li>
                        <li><a href="{{ route('pages.privacy') }}">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>
            <div style="margin-top:34px;padding-top:18px;border-top:1px solid var(--tg-line);display:flex;flex-wrap:wrap;justify-content:space-between;gap:10px;font-size:11.5px;color:var(--tg-muted);" class="tg-mono">
                <span>&copy; {{ date('Y') }} {{ $tgPayload['brand_name'] }}</span>
                <span>TECH GALAXY · K71</span>
            </div>
        </div>
    </footer>

    {{-- Toast Feedback --}}
    <div x-show="toastMsg" x-cloak class="tg-toast" x-text="toastMsg" role="status" aria-live="polite"></div>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script defer src="{{ asset('themes/tech-galaxy/js/tech-galaxy.js') }}?v=1"></script>
