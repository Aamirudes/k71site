@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'arolax', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Built For Velocity.', 'subheadline' => 'Kinetic techwear, audio hardware, and limited studio editions.', 'cta' => 'Explore Drops'],
        [
            ['title' => 'Carbon Fiber Earbud Case', 'price' => 249900, 'compare' => 349900, 'cat' => 'Hardware', 'slug' => 'hardware', 'tone' => '#18181B'],
            ['title' => 'Stealth Utility Crossbody', 'price' => 399900, 'compare' => 0, 'cat' => 'Carry', 'slug' => 'carry', 'tone' => '#27272A'],
            ['title' => 'Mono Studio Headphones', 'price' => 799900, 'compare' => 1199900, 'cat' => 'Audio', 'slug' => 'audio', 'tone' => '#111113'],
            ['title' => 'Heavy Tech Fleece Hoodie', 'price' => 449900, 'compare' => 0, 'cat' => 'Apparel', 'slug' => 'apparel', 'tone' => '#202026'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog'];
@endphp
<link rel="stylesheet" href="{{ asset('themes/arolax/css/arolax.css') }}?v=1">
<div class="ax-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="ax-header">
        <a href="{{ $data['store_url'] }}" class="ax-brand">{{ $data['brand_name'] }}</a>
        <button type="button" class="ax-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $data['bag_count'] }}</span>)</button>
    </header>

    <section class="ax-hero"><div class="ax-wrap">
        <span class="ax-badge">Drop 01 · Live Now</span>
        <h1 class="ax-h1">{{ $s['headline'] }} <span>//</span></h1>
        <p class="ax-lead">{{ $s['subheadline'] }}</p>
        <a href="#catalog" class="ax-cta">{{ $s['cta'] }} ↗</a>
    </div></section>

    <div class="ax-marquee"><div class="ax-marquee-track">
        @for($i=0;$i<6;$i++)<span>KINETIC EDITION</span><span>✦</span><span>EXPRESS DISPATCH</span><span>✦</span>@endfor
    </div></div>

    <section class="ax-sec" id="catalog"><div class="ax-wrap">
        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:26px;">
            <h2 style="font-family:'Syne',sans-serif;font-size:28px;margin:0;text-transform:uppercase;">Active Drops</h2>
            <span style="font-size:12px;color:var(--ax-lime);font-weight:700;">{{ count($catalog) }} Items</span>
        </div>
        <div class="ax-grid">
            @foreach($catalog as $p)
                <article class="ax-card">
                    <a href="{{ $p['url'] }}" class="ax-card-img">
                        @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                    </a>
                    <a href="{{ $p['url'] }}" style="font-size:14px;font-weight:600;color:#fff;">{{ $p['title'] }}</a>
                    <div class="ax-price"><strong>{{ $p['price_formatted'] }}</strong>@if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif</div>
                    <button type="button" class="ax-atc" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">Add to Bag</button>
                </article>
            @endforeach
        </div>
    </div></section>

    <footer class="ax-footer"><div class="ax-wrap">© {{ date('Y') }} {{ $data['brand_name'] }} — Kinetic Storefront.</div></footer>
    <div class="ax-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
