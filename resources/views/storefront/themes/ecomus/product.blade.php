@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'ecomus', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/ecomus/css/ecomus.css') }}?v=1">
<div class="em-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="em-header"><div class="em-wrap em-header-inner">
        <a href="{{ $p['store_url'] }}" style="font-size:13px;font-weight:600;">← Back</a>
        <a href="{{ $p['store_url'] }}" class="em-logo">{{ $p['brand_name'] }}</a>
        <div class="em-actions"><button type="button" class="em-bag-btn" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag <span class="em-bag-dot" data-k71-bag-count>{{ $p['bag_count'] }}</span></button></div>
    </div></header>
    <main class="em-pdp">
        <div class="em-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
        <div style="display:flex;flex-direction:column;gap:18px;">
            <h1 style="font-size:30px;font-weight:500;letter-spacing:-0.02em;margin:0;">{{ $product->title }}</h1>
            <div class="em-price" style="font-size:22px;">
                <strong data-k71-pdp-price class="{{ $p['has_sale'] ? 'em-sale-p' : '' }}">{{ $p['price_formatted'] }}</strong>
                @if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif
            </div>
            @if($p['variants']->isNotEmpty())
                <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($p['variants'] as $v)
                        @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'One Size'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                        <button type="button" class="em-v-btn {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <button type="button" class="em-btn" style="width:100%;justify-content:center;" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}">Add to Bag</button>
            <p style="font-size:14px;line-height:1.7;color:var(--em-muted);margin:0;">{!! nl2br(e($product->description ?: 'Refined everyday silhouette designed for lasting comfort.')) !!}</p>
        </div>
    </main>
    <div class="em-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
