@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'redox', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/redox/css/redox.css') }}?v=1">
<div class="rx-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="rx-header"><div class="rx-wrap rx-h-inner">
        <a href="{{ $p['store_url'] }}" class="rx-brand">{{ $p['brand_name'] }}<span>.</span></a>
        <button type="button" class="rx-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $p['bag_count'] }}</span>)</button>
    </div></header>
    <main class="rx-pdp">
        <div class="rx-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
        <div style="display:flex;flex-direction:column;gap:18px;">
            <a href="{{ $p['store_url'] }}" style="font-size:12px;font-weight:700;color:var(--rx-red);text-transform:uppercase;">← Back to Drop</a>
            <h1 style="font-family:'Barlow Condensed',sans-serif;font-size:40px;line-height:1;text-transform:uppercase;margin:0;">{{ $product->title }}</h1>
            <div class="rx-price" style="font-size:24px;"><strong data-k71-pdp-price style="font-size:26px;">{{ $p['price_formatted'] }}</strong>@if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif</div>
            @if($p['variants']->isNotEmpty())
                <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($p['variants'] as $v)
                        @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Standard'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                        <button type="button" class="rx-v {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <button type="button" class="rx-cta" style="width:100%;justify-content:center;margin:0;" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}">Add to Bag</button>
            <p style="font-size:14px;line-height:1.7;color:#444;margin:0;">{!! nl2br(e($product->description ?: 'Graphic poster-grade edition built for daily wear.')) !!}</p>
        </div>
    </main>
    <div class="rx-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
