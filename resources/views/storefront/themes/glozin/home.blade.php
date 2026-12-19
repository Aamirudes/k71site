@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'glozin', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Curated Luxury. Effortless Scale.', 'subheadline' => 'High-contrast seasonal collections crafted for modern wardrobes.', 'cta' => 'Explore Collection'],
        [
            ['title' => 'Midnight Tailored Wool Coat', 'price' => 899900, 'compare' => 1299900, 'cat' => 'Outerwear', 'slug' => 'outerwear', 'tone' => '#0C0427'],
            ['title' => 'Sculpted Satin Evening Shirt', 'price' => 349900, 'compare' => 0, 'cat' => 'Tops', 'slug' => 'tops', 'tone' => '#1E1B4B'],
            ['title' => 'Architectural Leather Tote', 'price' => 599900, 'compare' => 799900, 'cat' => 'Bags', 'slug' => 'bags', 'tone' => '#312E81'],
            ['title' => 'Minimalist Knit Lounge Set', 'price' => 429900, 'compare' => 0, 'cat' => 'Sets', 'slug' => 'sets', 'tone' => '#1F2937'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog']; $cats = $data['categories'];
@endphp
<link rel="stylesheet" href="{{ asset('themes/glozin/css/glozin.css') }}?v=1">
<div class="gz-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="gz-header"><div class="gz-wrap gz-header-inner">
        <a href="{{ $data['store_url'] }}" class="gz-brand">{{ $data['brand_name'] }}</a>
        <nav class="gz-nav"><a href="#spotlight">Spotlight</a><a href="#catalog">Collection</a><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Account</a></nav>
        <button type="button" class="gz-bag-pill" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $data['bag_count'] }}</span>)</button>
    </div></header>

    <section class="gz-hero"><div class="gz-wrap">
        <span class="gz-hero-kicker">Flagship Edition</span>
        <h1 class="gz-hero-h1">{{ $s['headline'] }}</h1>
        <p class="gz-hero-sub">{{ $s['subheadline'] }}</p>
        <div class="gz-cta-row">
            <a href="#catalog" class="gz-btn-white">{{ $s['cta'] }}</a>
            <a href="#spotlight" class="gz-btn-ghost">View Spotlight</a>
        </div>
    </div></section>

    <section class="gz-sec" id="spotlight"><div class="gz-wrap">
        <div class="gz-tabs">
            <a href="#catalog" class="gz-tab is-active">All</a>
            @foreach(array_slice($cats, 0, 5) as $c)
                <a href="#catalog" class="gz-tab">{{ $c['name'] }}</a>
            @endforeach
        </div>
        <div class="gz-spotlight">
            @foreach(array_slice($catalog, 0, 3) as $item)
                <a href="{{ $item['url'] }}" class="gz-spot-card" style="background:{{ $item['tone'] }};">
                    @if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@endif
                    <div class="gz-spot-shade"></div>
                    <div class="gz-spot-copy"><h3>{{ $item['category'] }}</h3><span style="font-size:13px;opacity:.88;">{{ $item['title'] }}</span></div>
                </a>
            @endforeach
        </div>

        <h2 id="catalog" style="font-size:26px;font-weight:600;letter-spacing:-0.02em;margin:0 0 22px;">Featured Arrivals</h2>
        <div class="gz-grid">
            @foreach($catalog as $p)
                <article class="gz-card">
                    <a href="{{ $p['url'] }}" class="gz-card-img" style="background:{{ $p['tone'] }};">
                        @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                    </a>
                    <div class="gz-card-body">
                        <a href="{{ $p['url'] }}" class="gz-card-title">{{ $p['title'] }}</a>
                        <div class="gz-price"><strong>{{ $p['price_formatted'] }}</strong>@if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif</div>
                        <button type="button" class="gz-atc" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">Add to Bag</button>
                    </div>
                </article>
            @endforeach
        </div>
    </div></section>

    <footer class="gz-footer"><div class="gz-wrap" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <strong style="color:#fff;">{{ $data['brand_name'] }}</strong><span>© {{ date('Y') }} All rights reserved.</span>
    </div></footer>
    <div class="gz-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
