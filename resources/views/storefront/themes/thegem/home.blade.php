@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'thegem', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Built For Modern Living.', 'subheadline' => 'High-craft furniture, home essentials, and flagship collections ready to ship.', 'cta' => 'Explore Catalog'],
        [
            ['title' => 'Nordic Oak Lounge Chair', 'price' => 1899900, 'compare' => 2499900, 'cat' => 'Seating', 'slug' => 'seating', 'tone' => '#1E2433'],
            ['title' => 'Modular Walnut Media Console', 'price' => 2699900, 'compare' => 0, 'cat' => 'Storage', 'slug' => 'storage', 'tone' => '#2B354D'],
            ['title' => 'Fluted Glass Pendant Light', 'price' => 649900, 'compare' => 899900, 'cat' => 'Lighting', 'slug' => 'lighting', 'tone' => '#334155'],
            ['title' => 'Handwoven Wool Area Rug', 'price' => 1199900, 'compare' => 0, 'cat' => 'Textiles', 'slug' => 'textiles', 'tone' => '#475569'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog'];
    $lead = $catalog[0] ?? null;
@endphp
<link rel="stylesheet" href="{{ asset('themes/thegem/css/thegem.css') }}?v=1">
<div class="tgm-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <div class="tgm-top"><div class="tgm-wrap" style="display:flex;justify-content:space-between;"><span>Verified Direct Flagship</span><span>Fast Nationwide Delivery</span></div></div>
    <header class="tgm-header"><div class="tgm-wrap tgm-h-inner">
        <a href="{{ $data['store_url'] }}" class="tgm-brand">{{ $data['brand_name'] }}<span>.</span></a>
        <button type="button" class="tgm-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $data['bag_count'] }}</span>)</button>
    </div></header>

    <section class="tgm-hero"><div class="tgm-wrap tgm-hero-grid">
        <div>
            <h1 class="tgm-h1">{{ $s['headline'] }} <span>2026</span></h1>
            <p style="font-size:15px;color:#CBD5E1;line-height:1.6;max-width:480px;margin:0;">{{ $s['subheadline'] }}</p>
            <div class="tgm-stats">
                <div><strong>4.9★</strong><span>Customer Rating</span></div>
                <div><strong>48h</strong><span>Express Dispatch</span></div>
                <div><strong>100%</strong><span>Quality Checked</span></div>
            </div>
            <a href="#catalog" class="tgm-cta">{{ $s['cta'] }} →</a>
        </div>
        <div class="tgm-hero-box">
            @if(!empty($lead['image']))<img src="{{ $lead['image'] }}" alt="{{ $lead['title'] }}">@else<span>{{ $data['brand_name'] }}</span>@endif
        </div>
    </div></section>

    <div class="tgm-features"><div class="tgm-wrap tgm-feat-grid">
        <div class="tgm-feat"><strong>Premium Materials</strong>Sourced for durability</div>
        <div class="tgm-feat"><strong>Tracked Shipping</strong>Doorstep updates</div>
        <div class="tgm-feat"><strong>Easy Returns</strong>Hassle-free policy</div>
        <div class="tgm-feat"><strong>Direct Support</strong>Dedicated assistance</div>
    </div></div>

    <section class="tgm-sec" id="catalog"><div class="tgm-wrap">
        <h2 style="font-size:26px;font-weight:800;margin:0 0 24px;">Signature Collection</h2>
        <div class="tgm-grid">
            @foreach($catalog as $p)
                <article class="tgm-card">
                    <a href="{{ $p['url'] }}" class="tgm-card-img" style="background:{{ $p['tone'] }};">
                        @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                        @if($p['has_sale'] && $p['discount_pct'] > 0)<span class="tgm-badge">-{{ $p['discount_pct'] }}%</span>@endif
                    </a>
                    <div class="tgm-card-body">
                        <a href="{{ $p['url'] }}" style="font-size:14px;font-weight:700;">{{ $p['title'] }}</a>
                        <div style="font-size:15px;font-weight:800;">{{ $p['price_formatted'] }} @if($p['has_sale'])<s style="font-size:12px;color:#64748B;font-weight:500;">{{ $p['compare_formatted'] }}</s>@endif</div>
                        <button type="button" class="tgm-atc" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">Add to Bag</button>
                    </div>
                </article>
            @endforeach
        </div>
    </div></section>

    <footer class="tgm-footer"><div class="tgm-wrap">© {{ date('Y') }} {{ $data['brand_name'] }}. Multipurpose Flagship.</div></footer>
    <div class="tgm-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
