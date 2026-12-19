@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'uncode', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Crafted in quiet permanence.', 'subheadline' => 'Fine timepieces, sculptural jewellery, and heirloom editions presented with gallery stillness.', 'cta' => 'View Collection'],
        [
            ['title' => 'Chronograph Heritage 38mm', 'price' => 2899900, 'compare' => 0, 'cat' => 'Watches', 'slug' => 'watches', 'tone' => '#E8E3DC'],
            ['title' => 'Brushed Gold Signet Ring', 'price' => 1249900, 'compare' => 1499900, 'cat' => 'Jewelry', 'slug' => 'jewelry', 'tone' => '#EFECE6'],
            ['title' => 'Minimal Pearl Drop Earrings', 'price' => 799900, 'compare' => 0, 'cat' => 'Jewelry', 'slug' => 'jewelry', 'tone' => '#E5DFD6'],
            ['title' => 'Sapphire Dress Watch Silver', 'price' => 3499900, 'compare' => 3999900, 'cat' => 'Watches', 'slug' => 'watches', 'tone' => '#EDE9E2'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog'];
@endphp
<link rel="stylesheet" href="{{ asset('themes/uncode/css/uncode.css') }}?v=1">
<div class="uc-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="uc-header">
        <a href="{{ $data['store_url'] }}" class="uc-brand">{{ $data['brand_name'] }}</a>
        <button type="button" class="uc-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $data['bag_count'] }}</span>)</button>
    </header>

    <section class="uc-wrap uc-hero">
        <span class="uc-eyebrow">Fine Edition · {{ date('Y') }}</span>
        <h1 class="uc-h1"><em>{{ $s['headline'] }}</em></h1>
        <p class="uc-lead">{{ $s['subheadline'] }}</p>
        <a href="#catalog" class="uc-link-btn">{{ $s['cta'] }}</a>
    </section>

    <section class="uc-wrap">
        <div class="uc-masonry">
            <div class="uc-tile">@if(!empty($catalog[0]['image']))<img src="{{ $catalog[0]['image'] }}" alt="{{ $catalog[0]['title'] }}">@else<span>{{ $catalog[0]['category'] ?? 'Archive' }}</span>@endif</div>
            <div class="uc-tile" style="aspect-ratio:4/5;">@if(!empty($catalog[1]['image']))<img src="{{ $catalog[1]['image'] }}" alt="{{ $catalog[1]['title'] }}">@else<span>{{ $catalog[1]['category'] ?? 'Edition' }}</span>@endif</div>
        </div>

        <div class="uc-grid" id="catalog">
            @foreach($catalog as $p)
                <article class="uc-card">
                    <a href="{{ $p['url'] }}" class="uc-card-img" style="background:{{ $p['tone'] }};">
                        @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                    </a>
                    <a href="{{ $p['url'] }}" style="font-size:13px;font-weight:500;">{{ $p['title'] }}</a>
                    <div style="font-size:13px;color:var(--uc-muted);">{{ $p['price_formatted'] }}</div>
                    <button type="button" class="uc-atc" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">Add to Bag</button>
                </article>
            @endforeach
        </div>
    </section>

    <footer class="uc-footer">© {{ date('Y') }} {{ $data['brand_name'] }} — Gallery Commerce</footer>
    <div class="uc-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
