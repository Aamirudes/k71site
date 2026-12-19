@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'thegem', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/thegem/css/thegem.css') }}?v=1">
<div class="tgm-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="tgm-header"><div class="tgm-wrap tgm-h-inner">
        <a href="{{ $p['store_url'] }}" class="tgm-brand">{{ $p['brand_name'] }}<span>.</span></a>
        <button type="button" class="tgm-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $p['bag_count'] }}</span>)</button>
    </div></header>
    <main class="tgm-pdp">
        <div class="tgm-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
        <div style="display:flex;flex-direction:column;gap:18px;">
            <a href="{{ $p['store_url'] }}" style="font-size:13px;font-weight:700;color:var(--tgm-teal);">← Back to Catalog</a>
            <h1 style="font-size:30px;font-weight:800;margin:0;">{{ $product->title }}</h1>
            <div style="font-size:24px;font-weight:800;"><span data-k71-pdp-price>{{ $p['price_formatted'] }}</span>@if($p['has_sale']) <s style="color:#64748B;font-size:16px;">{{ $p['compare_formatted'] }}</s>@endif</div>
            @if($p['variants']->isNotEmpty())
                <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($p['variants'] as $v)
                        @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Standard'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                        <button type="button" class="tgm-v {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <button type="button" class="tgm-cta" style="width:100%;justify-content:center;" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}">Add to Bag</button>
            <p style="font-size:14px;line-height:1.7;color:#475569;margin:0;">{!! nl2br(e($product->description ?: 'Crafted to flagship standards for everyday performance.')) !!}</p>
        </div>
    </main>
    <div class="tgm-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
