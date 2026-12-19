@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'arolax', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/arolax/css/arolax.css') }}?v=1">
<div class="ax-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="ax-header">
        <a href="{{ $p['store_url'] }}" class="ax-brand">{{ $p['brand_name'] }}</a>
        <button type="button" class="ax-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $p['bag_count'] }}</span>)</button>
    </header>
    <main class="ax-pdp">
        <div class="ax-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
        <div style="display:flex;flex-direction:column;gap:18px;">
            <a href="{{ $p['store_url'] }}" style="font-size:12px;color:var(--ax-lime);font-weight:700;">← Back to Drops</a>
            <h1 style="font-family:'Syne',sans-serif;font-size:32px;margin:0;color:#fff;">{{ $product->title }}</h1>
            <div class="ax-price" style="font-size:24px;"><strong data-k71-pdp-price style="font-size:26px;">{{ $p['price_formatted'] }}</strong>@if($p['has_sale'])<s>{{ $p['compare_formatted'] }}</s>@endif</div>
            @if($p['variants']->isNotEmpty())
                <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($p['variants'] as $v)
                        @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Default'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                        <button type="button" class="ax-v {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <button type="button" class="ax-cta" style="width:100%;justify-content:center;" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}">Add to Bag</button>
            <p style="font-size:14px;line-height:1.7;color:var(--ax-muted);margin:0;">{!! nl2br(e($product->description ?: 'Engineered in limited runs with precision finishes.')) !!}</p>
        </div>
    </main>
    <div class="ax-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
