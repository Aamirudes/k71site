@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'blonwe', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/blonwe/css/blonwe.css') }}?v=1">
<div class="bw-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="bw-header"><div class="bw-wrap bw-header-grid">
        <a href="{{ $p['store_url'] }}" class="bw-brand">{{ $p['brand_name'] }}</a>
        <div></div>
        <button type="button" class="bw-bag-btn" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag <span class="bw-bag-count" data-k71-bag-count>{{ $p['bag_count'] }}</span></button>
    </div></header>
    <div class="bw-wrap">
        <main class="bw-pdp">
            <div class="bw-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <a href="{{ $p['store_url'] }}" style="font-size:12px;font-weight:700;color:var(--bw-blue);">← Back to {{ $p['brand_name'] }}</a>
                <h1 style="font-size:26px;font-weight:800;margin:0;line-height:1.2;">{{ $product->title }}</h1>
                <div class="bw-price-row">
                    <strong data-k71-pdp-price style="font-size:28px;">{{ $p['price_formatted'] }}</strong>
                    @if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s><span class="bw-disc" style="position:static;">{{ $p['discount_pct'] }}% OFF</span>@endif
                </div>
                <p style="font-size:14px;line-height:1.65;color:#4B5563;margin:0;">{!! nl2br(e($product->description ?: 'Premium hardware and reliable everyday performance backed by seller support.')) !!}</p>
                @if($p['variants']->isNotEmpty())
                    <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                        @foreach($p['variants'] as $v)
                            @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Standard'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                            <button type="button" class="bw-v-pill {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                        @endforeach
                    </div>
                @endif
                <button type="button" class="bw-atc" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}" style="padding:14px;font-size:14px;">Add to Cart</button>
            </div>
        </main>
    </div>
    <div class="bw-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
