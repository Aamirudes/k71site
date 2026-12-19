@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'ohio', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Objects Built With Clarity.', 'subheadline' => 'Studio-curated furniture, lighting, and tactile everyday pieces.', 'cta' => 'Explore Index'],
        [
            ['title' => 'Monolith Travertine Side Table', 'price' => 1499900, 'compare' => 1999900, 'cat' => 'Furniture', 'slug' => 'furniture', 'tone' => '#18181B'],
            ['title' => 'Brushed Steel Arc Lamp', 'price' => 849900, 'compare' => 0, 'cat' => 'Lighting', 'slug' => 'lighting', 'tone' => '#3F3F46'],
            ['title' => 'Matte Ceramic Sculptural Vase', 'price' => 299900, 'compare' => 429900, 'cat' => 'Decor', 'slug' => 'decor', 'tone' => '#52525B'],
            ['title' => 'Walnut Desk Organiser Set', 'price' => 389900, 'compare' => 0, 'cat' => 'Objects', 'slug' => 'objects', 'tone' => '#27272A'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog']; $cats = $data['categories'];
    $lead = $catalog[0] ?? null;
@endphp
<link rel="stylesheet" href="{{ asset('themes/ohio/css/ohio.css') }}?v=1">
<div class="oh-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <div class="oh-shell">
        <aside class="oh-rail">{{ $data['brand_name'] }} · Studio Edition {{ date('Y') }}</aside>
        <div>
            <header class="oh-header">
                <a href="{{ $data['store_url'] }}" class="oh-brand"><span class="oh-dot"></span>{{ $data['brand_name'] }}</a>
                <button type="button" class="oh-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $data['bag_count'] }}</span>)</button>
            </header>

            <section class="oh-hero">
                <div>
                    <span class="oh-kicker">Creative Object Store</span>
                    <h1 class="oh-h1">{{ $s['headline'] }}</h1>
                    <p style="font-size:16px;color:#52525B;max-width:480px;line-height:1.6;margin:0 0 26px;">{{ $s['subheadline'] }}</p>
                    <a href="#catalog" class="oh-btn">{{ $s['cta'] }} →</a>
                </div>
                <div class="oh-hero-card">
                    @if(!empty($lead['image']))<img src="{{ $lead['image'] }}" alt="{{ $lead['title'] }}">@else<span>{{ $lead['category'] ?? 'Index 01' }}</span>@endif
                </div>
            </section>

            <section class="oh-index-sec">
                <div style="font-size:12px;font-weight:700;letter-spacing:0.14em;text-transform:uppercase;color:#666;margin-bottom:10px;">Collection Index</div>
                @foreach(array_slice($cats, 0, 4) as $idx => $c)
                    <a href="#catalog" class="oh-index-row">
                        <span class="oh-num">0{{ $idx + 1 }}</span>
                        <span style="font-size:20px;font-weight:700;">{{ $c['name'] }}</span>
                        <span style="font-size:18px;">↗</span>
                    </a>
                @endforeach

                <div class="oh-grid" id="catalog">
                    @foreach($catalog as $p)
                        <article class="oh-card">
                            <a href="{{ $p['url'] }}" class="oh-card-img" style="background:{{ $p['tone'] }};">
                                @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                            </a>
                            <a href="{{ $p['url'] }}" style="font-size:14px;font-weight:700;">{{ $p['title'] }}</a>
                            <div style="font-size:14px;"><strong>{{ $p['price_formatted'] }}</strong>@if($p['has_sale']) <s style="color:#888;font-size:12px;">{{ $p['compare_formatted'] }}</s>@endif</div>
                            <button type="button" class="oh-atc" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">Add to Bag</button>
                        </article>
                    @endforeach
                </div>
            </section>

            <footer class="oh-footer">© {{ date('Y') }} {{ $data['brand_name'] }}. Studio Commerce.</footer>
        </div>
    </div>
    <div class="oh-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
