@php
    $ptService = app(\App\Services\Storefront\Themes\PatikeThemeService::class);
    $ptPayload = $ptService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $ptPayload['settings'];
    $catalog = $ptPayload['catalog'];
    $categories = $ptPayload['categories'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Patike');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#pt-top';
    $monogram = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $brandName) ?: 'P', 0, 1));
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500;1,600&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/patike/css/patike.css') }}?v=1">

<div class="pt-root" id="pt-top"
     style="--pt-bezel: {{ $s['bezel_color'] }}; --pt-amber: {{ $s['accent_amber'] }}; --pt-navy: {{ $s['navy_color'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}">

    {{-- Centered Frosted Glass Pill Header --}}
    <header class="pt-pill-nav">
        <a href="{{ $storeUrl }}" class="pt-monogram">{{ $monogram }}<span style="font-size:15px;font-style:normal;letter-spacing:.18em;margin-left:8px;font-family:var(--pt-body);font-weight:500;">{{ strtoupper(\Illuminate\Support\Str::limit($brandName, 14, '')) }}</span></a>

        <div class="pt-nav-actions">
            <button type="button" class="pt-grid-btn" data-pt-menu-open aria-label="Open index menu">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor">
                    <circle cx="3" cy="3" r="1.4"/><circle cx="8" cy="3" r="1.4"/><circle cx="13" cy="3" r="1.4"/>
                    <circle cx="3" cy="8" r="1.4"/><circle cx="8" cy="8" r="1.4"/><circle cx="13" cy="8" r="1.4"/>
                    <circle cx="3" cy="13" r="1.4"/><circle cx="8" cy="13" r="1.4"/><circle cx="13" cy="13" r="1.4"/>
                </svg>
            </button>
            <span class="pt-nav-divider" aria-hidden="true"></span>
            <button type="button" class="pt-bag-btn"
                    onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                    aria-label="Open Bag">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                <span class="pt-bag-count" data-pt-bag-count>{{ $bagCount }}</span>
            </button>
        </div>
    </header>

    {{-- Full-Screen Category Index Overlay --}}
    <div class="pt-menu-overlay" id="pt-menu-overlay" role="dialog" aria-label="Atelier Navigation">
        <button type="button" class="pt-menu-close" data-pt-menu-close aria-label="Close menu">✕</button>
        <div class="pt-menu-links">
            @foreach($categories as $c)
                <a href="#pt-collection" data-pt-menu-close>{{ $c }}</a>
            @endforeach
            <a href="#pt-atelier" data-pt-menu-close>About us</a>
            <a href="{{ route('cart.index') }}">Bag ({{ $bagCount }})</a>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">{{ auth()->check() ? 'Orders' : 'Sign In' }}</a>
        </div>
    </div>

    {{-- Rounded Viewport Shell --}}
    <div class="pt-shell">
        {{-- 1. Ethereal Cloud Hero --}}
        <section class="pt-hero">
            @if(!empty($s['hero_bg_image']))
                <img src="{{ $s['hero_bg_image'] }}" alt="{{ $brandName }} cloud hero" class="pt-hero-bg-img">
            @endif
            <div class="pt-hero-inner">
                <div class="pt-eyebrow">{{ $s['eyebrow'] }}</div>
                <h1 class="pt-hero-title">{{ $s['hero_headline'] }}</h1>
                <p class="pt-hero-sub">{{ $s['hero_sub'] }}</p>
                <a href="#pt-collection" class="pt-hero-pill-cta">Explore Collection →</a>
                <div>
                    <a href="#pt-collection" class="pt-scroll-cue">
                        <span>{{ $s['hero_scroll_label'] }}</span>
                        <span aria-hidden="true">⌄</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- 2. Swiss Category Ribbon --}}
        <nav class="pt-cats-strip" aria-label="Collections">
            @foreach($categories as $cat)
                <a href="#pt-collection">{{ $cat }}</a>
            @endforeach
        </nav>

        {{-- 3. Editorial Collection Grid --}}
        <section class="pt-section" id="pt-collection">
            <div class="pt-sec-head">
                <h2>The Collection</h2>
                <span>{{ count($catalog) }} Pieces</span>
            </div>
            <div class="pt-grid">
                @foreach($catalog as $item)
                    <article class="pt-card">
                        <a href="{{ $item['url'] }}" class="pt-card-media" style="background: {{ $item['tone'] }};">
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            @else
                                <span style="font-family:var(--pt-display);font-style:italic;font-size:34px;color:rgba(28,26,23,.45);">{{ substr($item['title'], 0, 1) }}</span>
                            @endif
                        </a>
                        <div class="pt-card-cat">{{ $item['category'] }}</div>
                        <a href="{{ $item['url'] }}" class="pt-card-title">{{ $item['title'] }}</a>
                        <div class="pt-card-row">
                            <span class="pt-card-price">{{ $item['price_formatted'] }}</span>
                            <button type="button" class="pt-card-add"
                                    data-pt-atc
                                    data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
                                    data-product-id="{{ $item['numeric_id'] ?? '' }}"
                                    data-variant-id="{{ $item['variant_id'] ?? '' }}">
                                Add
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- 4. Dark Obsidian Leather Atelier Band --}}
        <section class="pt-atelier" id="pt-atelier">
            <div class="pt-atelier-inner">
                <div class="pt-atelier-kicker">Atelier Craft</div>
                <h2>{{ $s['atelier_heading'] }}</h2>
                <p>{{ $s['atelier_body'] }}</p>
                <div class="pt-pillars">
                    <div><strong>01</strong><span>Small Batch</span></div>
                    <div><strong>02</strong><span>Hand Finished</span></div>
                    <div><strong>03</strong><span>Built To Last</span></div>
                </div>
            </div>
        </section>

        {{-- 5. Midnight Navy Atelier Footer --}}
        <footer class="pt-footer">
            <div class="pt-footer-mark">{{ $monogram }}</div>
            <div style="font-size:12px;letter-spacing:.34em;text-transform:uppercase;color:rgba(255,255,255,.78);">{{ $brandName }}</div>
            <nav class="pt-footer-links">
                <a href="#pt-collection">Shop</a>
                <a href="#pt-atelier">About</a>
                <a href="{{ route('cart.index') }}">Bag</a>
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Account</a>
            </nav>
            <div class="pt-footer-copy">© {{ date('Y') }} {{ $brandName }} · Swiss Atelier Edition</div>
        </footer>
    </div>

    <div class="pt-toast" id="pt-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/patike/js/patike.js') }}?v=1" defer></script>
