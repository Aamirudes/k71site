@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'ecomus', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Effortless Form. Modern Essentials.', 'subheadline' => 'Refined silhouettes crafted for everyday rhythm and seasonal dressing.', 'cta' => 'Shop Collection'],
        [
            ['title' => 'Structured Cotton Overshirt', 'price' => 279900, 'compare' => 399900, 'cat' => 'Outerwear', 'slug' => 'outerwear', 'tone' => '#27272A'],
            ['title' => 'Ribbed Merino Knit Polo', 'price' => 229900, 'compare' => 0, 'cat' => 'Knitwear', 'slug' => 'knitwear', 'tone' => '#52525B'],
            ['title' => 'Pleated Wide-Leg Trouser', 'price' => 319900, 'compare' => 449900, 'cat' => 'Bottoms', 'slug' => 'bottoms', 'tone' => '#3F3F46'],
            ['title' => 'Heavyweight Boxy Tee', 'price' => 119900, 'compare' => 0, 'cat' => 'Essentials', 'slug' => 'essentials', 'tone' => '#71717A'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog']; $cats = $data['categories'];
    $lead = $catalog[0] ?? null;
@endphp
<link rel="stylesheet" href="{{ asset('themes/ecomus/css/ecomus.css') }}?v=1">
<div class="em-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <div class="em-ticker"><div class="em-ticker-track">
        @for($i=0;$i<4;$i++)<span>SPRING SUMMER EDIT · FREE SHIPPING</span><span>•</span><span>NEW ARRIVALS WEEKLY</span><span>•</span>@endfor
    </div></div>
    <header class="em-header"><div class="em-wrap em-header-inner">
        <nav class="em-nav"><a href="#categories">Categories</a><a href="#catalog">Shop</a><a href="#editorial">Lookbook</a></nav>
        <a href="{{ $data['store_url'] }}" class="em-logo">{{ $data['brand_name'] }}</a>
        <div class="em-actions">
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Account</a>
            <button type="button" class="em-bag-btn" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">
                Bag <span class="em-bag-dot" data-k71-bag-count>{{ $data['bag_count'] }}</span>
            </button>
        </div>
    </div></header>

    <section class="em-hero">
        <div class="em-hero-copy">
            <span class="em-eyebrow">New Season</span>
            <h1 class="em-h1">{{ $s['headline'] }}</h1>
            <p class="em-lead">{{ $s['subheadline'] }}</p>
            <a href="#catalog" class="em-btn">{{ $s['cta'] }} →</a>
        </div>
        <div class="em-hero-media">
            @if(!empty($lead['image']))<img src="{{ $lead['image'] }}" alt="{{ $lead['title'] }}">@else<span>{{ $data['brand_name'] }}</span>@endif
        </div>
    </section>

    <section class="em-sec" id="categories"><div class="em-wrap">
        <h2 class="em-sec-title">Shop by Category</h2>
        <div class="em-circles">
            @foreach(array_slice($cats, 0, 6) as $c)
                <a href="#catalog" class="em-circle-card">
                    <div class="em-circle-img" style="background:{{ $c['tone'] }};">
                        @if(!empty($c['image']))<img src="{{ $c['image'] }}" alt="{{ $c['name'] }}" loading="lazy">@else<span>{{ substr($c['name'],0,1) }}</span>@endif
                    </div>
                    <span>{{ $c['name'] }}</span>
                </a>
            @endforeach
        </div>
    </div></section>

    <section class="em-sec" id="catalog" style="padding-top:16px;"><div class="em-wrap">
        <h2 class="em-sec-title">Best Sellers</h2>
        <div class="em-grid">
            @foreach($catalog as $p)
                <article class="em-card">
                    <div class="em-card-media" style="background:{{ $p['tone'] }};">
                        <a href="{{ $p['url'] }}" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;">
                            @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                        </a>
                        @if($p['has_sale'] && $p['discount_pct'] > 0)<span class="em-sale-tag">-{{ $p['discount_pct'] }}%</span>@endif
                        <button type="button" class="em-quick-add" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">+ Quick Add</button>
                    </div>
                    <a href="{{ $p['url'] }}" class="em-card-title">{{ $p['title'] }}</a>
                    <div class="em-price">
                        <strong class="{{ $p['has_sale'] ? 'em-sale-p' : '' }}">{{ $p['price_formatted'] }}</strong>
                        @if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif
                    </div>
                    <div class="em-swatches" aria-hidden="true"><span class="em-sw" style="background:#111;"></span><span class="em-sw" style="background:#C8BFB3;"></span><span class="em-sw" style="background:#4A5568;"></span></div>
                </article>
            @endforeach
        </div>

        <div class="em-split-promo" id="editorial">
            <div class="em-split-copy">
                <span class="em-eyebrow" style="margin:0;">Editorial Focus</span>
                <h2 style="font-size:32px;font-weight:500;letter-spacing:-0.02em;margin:0;">Designed to pair effortlessly.</h2>
                <p style="font-size:14px;color:var(--em-muted);line-height:1.6;margin:0;">Explore timeless silhouettes cut in breathable natural blends with elevated drape.</p>
                <a href="#catalog" class="em-btn">Explore Edit</a>
            </div>
            <div style="min-height:280px;background:#18181B;display:flex;align-items:center;justify-content:center;color:#fff;font-size:24px;font-weight:600;overflow:hidden;">
                @if(!empty($catalog[1]['image']))<img src="{{ $catalog[1]['image'] }}" alt="Lookbook" style="width:100%;height:100%;object-fit:cover;">@else<span>Lookbook 2026</span>@endif
            </div>
        </div>
    </div></section>

    <footer class="em-footer"><div class="em-wrap" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <strong>{{ $data['brand_name'] }}</strong><span>© {{ date('Y') }} All rights reserved.</span>
    </div></footer>
    <div class="em-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
