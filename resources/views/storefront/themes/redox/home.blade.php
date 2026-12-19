@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'redox', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Built For Impact.', 'subheadline' => 'Bold silhouettes, graphic contrast, and limited edition footwear.', 'cta' => 'Shop The Drop'],
        [
            ['title' => 'Crimson High-Top Court Shoe', 'price' => 549900, 'compare' => 799900, 'cat' => 'Sneakers', 'slug' => 'sneakers', 'tone' => '#141414'],
            ['title' => 'Monolith Black Chelsea Boot', 'price' => 699900, 'compare' => 0, 'cat' => 'Boots', 'slug' => 'boots', 'tone' => '#262626'],
            ['title' => 'Studio Runner V2 Knit', 'price' => 429900, 'compare' => 599900, 'cat' => 'Running', 'slug' => 'running', 'tone' => '#1F1F1F'],
            ['title' => 'Minimal Suede Low Trainer', 'price' => 389900, 'compare' => 0, 'cat' => 'Trainers', 'slug' => 'trainers', 'tone' => '#2B2B2B'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog'];
@endphp
<link rel="stylesheet" href="{{ asset('themes/redox/css/redox.css') }}?v=1">
<div class="rx-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="rx-header"><div class="rx-wrap rx-h-inner">
        <a href="{{ $data['store_url'] }}" class="rx-brand">{{ $data['brand_name'] }}<span>.</span></a>
        <button type="button" class="rx-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $data['bag_count'] }}</span>)</button>
    </div></header>

    <section class="rx-wrap rx-hero">
        <h1 class="rx-h1">{{ $s['headline'] }}<br><em>2026</em></h1>
        <div>
            <p style="font-size:15px;line-height:1.6;color:#D4D4D4;margin:0;">{{ $s['subheadline'] }}</p>
            <a href="#catalog" class="rx-cta">{{ $s['cta'] }} →</a>
        </div>
    </section>

    <section class="rx-white-band" id="catalog"><div class="rx-wrap">
        <h2 class="rx-sec-title">Featured Editions</h2>
        <div class="rx-grid">
            @foreach($catalog as $p)
                <article class="rx-card">
                    <a href="{{ $p['url'] }}" class="rx-card-img">
                        @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                    </a>
                    <a href="{{ $p['url'] }}" style="font-size:14px;font-weight:700;">{{ $p['title'] }}</a>
                    <div class="rx-price"><strong>{{ $p['price_formatted'] }}</strong>@if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif</div>
                    <button type="button" class="rx-atc" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">Add to Bag</button>
                </article>
            @endforeach
        </div>
    </div></section>

    <footer class="rx-footer"><div class="rx-wrap">© {{ date('Y') }} {{ $data['brand_name'] }}. All rights reserved.</div></footer>
    <div class="rx-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
