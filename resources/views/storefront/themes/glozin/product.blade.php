@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'glozin', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/glozin/css/glozin.css') }}?v=1">
<div class="gz-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="gz-header"><div class="gz-wrap gz-header-inner">
        <a href="{{ $p['store_url'] }}" class="gz-brand">{{ $p['brand_name'] }}</a>
        <button type="button" class="gz-bag-pill" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $p['bag_count'] }}</span>)</button>
    </div></header>
    <main class="gz-pdp">
        <div class="gz-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
        <div style="display:flex;flex-direction:column;gap:18px;">
            <a href="{{ $p['store_url'] }}" style="font-size:13px;font-weight:600;color:var(--gz-muted);">← Back to Store</a>
            <h1 style="font-size:30px;font-weight:600;letter-spacing:-0.02em;margin:0;">{{ $product->title }}</h1>
            <div class="gz-price" style="font-size:22px;"><strong data-k71-pdp-price>{{ $p['price_formatted'] }}</strong>@if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif</div>
            @if($p['variants']->isNotEmpty())
                <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($p['variants'] as $v)
                        @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Default'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                        <button type="button" class="gz-v-pill {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <button type="button" class="gz-atc" style="padding:14px;border-radius:999px;font-size:13px;" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}">Add to Bag</button>
            <p style="font-size:14px;line-height:1.7;color:var(--gz-muted);margin:0;">{!! nl2br(e($product->description ?: 'Curated luxury piece designed for timeless wear.')) !!}</p>
        </div>
    </main>
    <div class="gz-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
