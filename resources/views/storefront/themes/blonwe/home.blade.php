@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'blonwe', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Next-Gen Deals. Direct Prices.', 'subheadline' => 'Verified electronics, gadgets, and everyday essentials shipped express.', 'cta' => 'Shop Flash Deals'],
        [
            ['title' => 'Ultra ANC Wireless Headphones', 'price' => 499900, 'compare' => 899900, 'cat' => 'Audio', 'slug' => 'audio', 'tone' => '#0F172A'],
            ['title' => '4K Smart Watch Titanium', 'price' => 649900, 'compare' => 999900, 'cat' => 'Wearables', 'slug' => 'wearables', 'tone' => '#1D4ED8'],
            ['title' => 'GaN 100W Fast Charger Dock', 'price' => 249900, 'compare' => 399900, 'cat' => 'Accessories', 'slug' => 'accessories', 'tone' => '#334155'],
            ['title' => 'Mechanical Gaming Keyboard 75%', 'price' => 549900, 'compare' => 799900, 'cat' => 'Computing', 'slug' => 'computing', 'tone' => '#1E3A8A'],
            ['title' => 'Portable Bluetooth Bass Speaker', 'price' => 329900, 'compare' => 499900, 'cat' => 'Audio', 'slug' => 'audio', 'tone' => '#0369A1'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog']; $cats = $data['categories'];
    $lead = $catalog[0] ?? null;
@endphp
<link rel="stylesheet" href="{{ asset('themes/blonwe/css/blonwe.css') }}?v=1">
<div class="bw-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <div class="bw-topbar"><div class="bw-wrap bw-topbar-inner"><span>Express Dispatch · Pan-India Delivery</span><span>100% Authentic Warranty</span></div></div>
    <header class="bw-header">
        <div class="bw-wrap bw-header-grid">
            <a href="{{ $data['store_url'] }}" class="bw-brand">{{ $data['brand_name'] }}</a>
            <form class="bw-search" action="{{ $data['store_url'] }}" method="get">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search electronics, gadgets, brands...">
                <button type="submit">SEARCH</button>
            </form>
            <button type="button" class="bw-bag-btn" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">
                Bag <span class="bw-bag-count" data-k71-bag-count>{{ $data['bag_count'] }}</span>
            </button>
        </div>
    </header>

    <main class="bw-wrap">
        <section class="bw-hero-grid">
            <aside class="bw-dept-panel">
                <div class="bw-dept-head">All Departments</div>
                @foreach(array_slice($cats, 0, 7) as $c)
                    <a href="#catalog">{{ $c['name'] }} <span>›</span></a>
                @endforeach
            </aside>
            <div class="bw-hero-main">
                <div>
                    <span class="bw-hero-pill">Super Value Event</span>
                    <h1 class="bw-hero-h1">{{ $s['headline'] }}</h1>
                    <p class="bw-hero-sub">{{ $s['subheadline'] }}</p>
                    <a href="#catalog" class="bw-btn-amber">{{ $s['cta'] }} →</a>
                </div>
                <div class="bw-hero-art">
                    @if(!empty($lead['image']))<img src="{{ $lead['image'] }}" alt="{{ $lead['title'] }}">@else<span>{{ $lead['category'] ?? 'Top Deal' }}</span>@endif
                </div>
            </div>
            @if($lead)
                <aside class="bw-side-deal">
                    <div>
                        <span class="bw-deal-tag">Deal of the Day</span>
                        <h3 style="margin:6px 0 4px;font-size:16px;">{{ $lead['title'] }}</h3>
                        <div class="bw-price-row"><strong>{{ $lead['price_formatted'] }}</strong>@if($lead['has_sale'])<s>{{ $lead['compare_formatted'] }}</s>@endif</div>
                        <div class="bw-meter"><span></span></div>
                        <div style="font-size:11px;color:#6B7280;margin-top:4px;">Selling fast · Limited stock</div>
                    </div>
                    <button type="button" class="bw-atc" data-k71-atc data-demo="{{ $lead['is_demo'] ? '1' : '0' }}" data-product-id="{{ $lead['numeric_id'] ?? '' }}" data-variant-id="{{ $lead['variant_id'] ?? '' }}">Grab Deal</button>
                </aside>
            @endif
        </section>

        <section class="bw-sec">
            <div class="bw-cat-strip">
                @foreach(array_slice($cats, 0, 6) as $c)
                    <a href="#catalog" class="bw-cat-chip">{{ $c['name'] }}</a>
                @endforeach
            </div>
            <div class="bw-sec-head" id="catalog"><h2 class="bw-sec-title">Trending & Best Sellers</h2><a href="#catalog" style="color:var(--bw-blue);font-size:13px;font-weight:700;">View All →</a></div>
            <div class="bw-grid">
                @foreach($catalog as $p)
                    <article class="bw-card">
                        <a href="{{ $p['url'] }}" class="bw-card-img" style="background:{{ $p['tone'] }};">
                            @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                            @if($p['has_sale'] && $p['discount_pct'] > 0)<span class="bw-disc">-{{ $p['discount_pct'] }}%</span>@endif
                        </a>
                        <a href="{{ $p['url'] }}" class="bw-card-title">{{ $p['title'] }}</a>
                        <div class="bw-price-row"><strong>{{ $p['price_formatted'] }}</strong>@if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif</div>
                        <button type="button" class="bw-atc" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">Add to Cart</button>
                    </article>
                @endforeach
            </div>
        </section>
    </main>

    <section class="bw-trust"><div class="bw-wrap bw-trust-grid">
        <div class="bw-trust-item"><strong>Fast Express Shipping</strong>Dispatched within 24–48 hrs</div>
        <div class="bw-trust-item"><strong>Secure Checkout</strong>Protected payment flow</div>
        <div class="bw-trust-item"><strong>Verified Seller</strong>Direct from {{ $data['brand_name'] }}</div>
        <div class="bw-trust-item"><strong>Easy Returns</strong>Hassle-free support</div>
    </div></section>
    <footer class="bw-footer"><div class="bw-wrap">© {{ date('Y') }} {{ $data['brand_name'] }}. Built on K71 Commerce.</div></footer>
    <div class="bw-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
