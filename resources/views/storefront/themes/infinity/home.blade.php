@php
    $infService = app(\App\Services\Storefront\Themes\InfinityThemeService::class);
    $infPayload = $infService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $infPayload['settings'];
    $catalog = $infPayload['catalog'];
    $quarters = $infPayload['quarters'];
    $stats = $infPayload['stats'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'INFINITY');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#inf-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $heroImg = $s['hero_image'] ?: ($catalog[0]['image'] ?? '');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/infinity/css/infinity.css') }}?v=1">

<div class="inf-root" id="inf-top"
     style="--inf-terra: {{ $s['accent_terracotta'] }}; --inf-black: {{ $s['court_bg'] }}; --inf-cream: {{ $s['cream_ink'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    {{-- Split Floating Top Bar --}}
    <header class="inf-nav">
        <a href="{{ $storeUrl }}" class="inf-mark">
            <span>{{ $s['hero_brand_mark'] }}</span>
            <span class="inf-mark-name">{{ strtoupper(\Illuminate\Support\Str::limit($brandName, 14, '')) }}</span>
        </a>

        <button type="button" class="inf-cta-box"
                onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                aria-label="Open Bag">
            <span>BAG (<span data-inf-bag>{{ $bagCount }}</span>)</span>
            <span class="inf-cta-arrow">→</span>
        </button>
    </header>

    {{-- 1. Volumetric Court-Spotlight Hero --}}
    <section class="inf-hero">
        <canvas id="inf-dust-canvas" class="inf-dust-canvas" aria-hidden="true"></canvas>
        <div class="inf-hero-watermark" aria-hidden="true">HIGH-PERFORMANCE</div>

        <div class="inf-wrap inf-hero-grid">
            <div>
                <p class="inf-hero-statement">
                    <strong>{{ $brandName }}™</strong> — {{ $s['hero_statement'] }}
                </p>
                <div class="inf-hero-btns">
                    <a href="#inf-drop" class="inf-cta-box">
                        <span>{{ $s['hero_cta_primary'] }}</span>
                        <span class="inf-cta-arrow">→</span>
                    </a>
                    <a href="#inf-tech" class="inf-ghost-btn">{{ $s['hero_cta_secondary'] }}</a>
                </div>
                <div class="inf-pulse-tag">
                    <span class="inf-pulse-dot" aria-hidden="true"></span>
                    <span>{{ $s['hero_tagline'] }}</span>
                </div>
            </div>

            <div class="inf-hero-stage">
                @if(!empty($heroImg))
                    <img src="{{ $heroImg }}" alt="{{ $brandName }} flagship" class="inf-hero-photo">
                @else
                    <div class="inf-hero-monolith">
                        <strong>{{ $s['hero_brand_mark'] }}</strong>
                        <span>PRO SERIES · 01</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="inf-hero-bottom">
            <div class="inf-scroll-hud">
                <span>⫼</span>
                <span>SCROLL TO EXPLORE</span>
            </div>
            <div class="inf-reticle">
                <div>TRK_01 · X 66 / Y 39</div>
                <div style="color:var(--inf-terra);">QTR CREW / 01</div>
            </div>
        </div>
    </section>

    {{-- 2. Trusted Every Possession Stats Band --}}
    <section class="inf-stats-band">
        <div class="inf-wrap">
            <h2 class="inf-monument-title">{{ $s['court_headline'] }}</h2>
            <div class="inf-stats-grid">
                @foreach($stats as $st)
                    <div class="inf-stat-cell">
                        <strong>{{ $st['val'] }}</strong>
                        <span>{{ $st['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. Four Quarters Tech Grid --}}
    <section class="inf-quarters" id="inf-tech">
        <div class="inf-wrap">
            <h2 class="inf-monument-title" style="max-width:980px;">{{ $s['quarters_headline'] }}</h2>
            <div class="inf-q-grid">
                @foreach($quarters as $qt)
                    <article class="inf-q-card">
                        <div class="inf-q-num">[ {{ $qt['q'] }} / 04 ]</div>
                        <h3>{{ $qt['title'] }}</h3>
                        <p>{{ $qt['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Dark Architectural Footwear Drop Grid --}}
    <section class="inf-catalog" id="inf-drop">
        <div class="inf-wrap">
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:34px;border-bottom:1px solid var(--inf-line);padding-bottom:14px;">
                <h2 style="font-family:var(--inf-display);font-size:clamp(34px,5vw,56px);margin:0;letter-spacing:.02em;">THE DROP.</h2>
                <span style="font-family:var(--inf-mono);font-size:11px;letter-spacing:.18em;color:var(--inf-terra);">{{ count($catalog) }} SKUS</span>
            </div>
            <div class="inf-pgrid">
                @foreach($catalog as $item)
                    <article class="inf-pcard">
                        <a href="{{ $item['url'] }}" class="inf-pmedia">
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            @else
                                <span style="font-family:var(--inf-display);font-size:48px;color:rgba(246,239,227,.14);">{{ $item['code'] }}</span>
                            @endif
                            <span class="inf-pcode">{{ $item['code'] }}</span>
                            @if($item['has_sale'] && $item['discount_pct'] > 0)
                                <span class="inf-pdisc">-{{ $item['discount_pct'] }}%</span>
                            @endif
                        </a>
                        <div class="inf-pbody">
                            <div class="inf-pcat">{{ $item['category'] }}</div>
                            <a href="{{ $item['url'] }}" class="inf-ptitle">{{ $item['title'] }}</a>
                            <div class="inf-pprice">
                                <span>{{ $item['price_formatted'] }}</span>
                                @if($item['has_sale'])
                                    <s>{{ $item['compare_formatted'] }}</s>
                                @endif
                            </div>
                            <button type="button" class="inf-patc"
                                    data-inf-atc
                                    data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
                                    data-product-id="{{ $item['numeric_id'] ?? '' }}"
                                    data-variant-id="{{ $item['variant_id'] ?? '' }}">
                                {{ $item['in_stock'] ? 'ADD TO BAG →' : 'SOLD OUT' }}
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Terracotta-Fade Monument Banner --}}
    <section class="inf-banner">
        <div class="inf-wrap">
            <div class="inf-banner-type">{{ $s['banner_line_1'] }}<br>{{ $s['banner_line_2'] }}</div>
        </div>
    </section>

    {{-- 6. Dusk Footer --}}
    <footer class="inf-footer">
        <div class="inf-wrap">
            <div class="inf-footer-mega">{{ $s['footer_headline'] }}</div>
            <div class="inf-footer-row">
                <span>{{ $s['hero_brand_mark'] }} {{ strtoupper($brandName) }} · © {{ date('Y') }}</span>
                <div style="display:flex;flex-wrap:wrap;gap:14px 24px;">
                    <a href="#inf-drop">Shop Drop</a>
                    <a href="#inf-tech">Tech</a>
                    <a href="{{ route('cart.index') }}">Bag</a>
                    <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Orders</a>
                </div>
            </div>
        </div>
    </footer>

    <div class="inf-toast" id="inf-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/infinity/js/infinity.js') }}?v=1" defer></script>
