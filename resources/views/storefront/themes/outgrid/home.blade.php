@php
    $data = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->build(
        'outgrid', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false,
        ['headline' => 'Everyday Rituals, Beautifully Smooth.', 'subheadline' => 'Botanical skincare, clean beauty, and thoughtful self-care essentials.', 'cta' => 'Shop Rituals'],
        [
            ['title' => 'Hydra Glow Vitamin C Serum', 'price' => 119900, 'compare' => 169900, 'cat' => 'Skincare', 'slug' => 'skincare', 'tone' => '#6366F1'],
            ['title' => 'Velvet Cloud Barrier Cream', 'price' => 149900, 'compare' => 0, 'cat' => 'Moisturizers', 'slug' => 'moisturizers', 'tone' => '#8B5CF6'],
            ['title' => 'Botanical Rosewater Mist', 'price' => 69900, 'compare' => 99900, 'cat' => 'Mists', 'slug' => 'mists', 'tone' => '#10B981'],
            ['title' => 'Silk Lip Balm Trio Set', 'price' => 89900, 'compare' => 0, 'cat' => 'Lip Care', 'slug' => 'lip-care', 'tone' => '#A855F7'],
        ]
    );
    $s = $data['settings']; $catalog = $data['catalog'];
    $lead = $catalog[0] ?? null;
@endphp
<link rel="stylesheet" href="{{ asset('themes/outgrid/css/outgrid.css') }}?v=1">
<div class="og-root" id="top" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <div class="og-wrap">
        <header class="og-nav-pill">
            <a href="{{ $data['store_url'] }}" class="og-brand"><span class="og-brand-dot"></span>{{ $data['brand_name'] }}</a>
            <button type="button" class="og-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag · <span data-k71-bag-count>{{ $data['bag_count'] }}</span></button>
        </header>

        <section class="og-bento-hero">
            <div class="og-hero-panel">
                <span class="og-chip">✦ Clean Formula · Everyday Calm</span>
                <h1 class="og-h1">{{ $s['headline'] }}</h1>
                <p class="og-lead">{{ $s['subheadline'] }}</p>
                <a href="#catalog" class="og-cta">{{ $s['cta'] }} →</a>
            </div>
            <div class="og-hero-visual">
                @if(!empty($lead['image']))<img src="{{ $lead['image'] }}" alt="{{ $lead['title'] }}">@else<span>{{ $data['brand_name'] }}</span>@endif
            </div>
        </section>

        <section id="catalog">
            <h2 style="font-size:24px;font-weight:800;letter-spacing:-0.02em;margin:0 0 20px;">Best-Loved Essentials</h2>
            <div class="og-grid">
                @foreach($catalog as $p)
                    <article class="og-card">
                        <a href="{{ $p['url'] }}" class="og-card-img" style="background:{{ $p['tone'] }};">
                            @if(!empty($p['image']))<img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy">@else<span>{{ $p['category'] }}</span>@endif
                        </a>
                        <a href="{{ $p['url'] }}" style="font-size:14px;font-weight:700;">{{ $p['title'] }}</a>
                        <div class="og-card-foot">
                            <div><strong>{{ $p['price_formatted'] }}</strong>@if($p['has_sale']) <s style="color:#888;font-size:12px;">{{ $p['compare_formatted'] }}</s>@endif</div>
                            <button type="button" class="og-plus" aria-label="Add to bag" data-k71-atc data-demo="{{ $p['is_demo'] ? '1' : '0' }}" data-product-id="{{ $p['numeric_id'] ?? '' }}" data-variant-id="{{ $p['variant_id'] ?? '' }}">+</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <footer class="og-footer">© {{ date('Y') }} {{ $data['brand_name'] }} · Soft Smooth Commerce</footer>
    </div>
    <div class="og-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
