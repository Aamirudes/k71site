@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'ohio', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/ohio/css/ohio.css') }}?v=1">
<div class="oh-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="oh-header">
        <a href="{{ $p['store_url'] }}" class="oh-brand"><span class="oh-dot"></span>{{ $p['brand_name'] }}</a>
        <button type="button" class="oh-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $p['bag_count'] }}</span>)</button>
    </header>
    <main class="oh-pdp">
        <div class="oh-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
        <div style="display:flex;flex-direction:column;gap:18px;">
            <a href="{{ $p['store_url'] }}" style="font-size:12px;font-weight:700;color:var(--oh-red);">← Back to Index</a>
            <h1 style="font-size:32px;font-weight:700;letter-spacing:-0.03em;margin:0;">{{ $product->title }}</h1>
            <div style="font-size:24px;font-weight:700;"><span data-k71-pdp-price>{{ $p['price_formatted'] }}</span>@if($p['has_sale']) <s style="color:#888;font-size:16px;">{{ $p['compare_formatted'] }}</s>@endif</div>
            @if($p['variants']->isNotEmpty())
                <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($p['variants'] as $v)
                        @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Standard'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                        <button type="button" class="oh-v {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <button type="button" class="oh-btn" style="width:100%;justify-content:center;" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}">Add to Bag</button>
            <p style="font-size:14px;line-height:1.7;color:#52525B;margin:0;">{!! nl2br(e($product->description ?: 'Architectural object crafted in limited studio runs.')) !!}</p>
        </div>
    </main>
    <div class="oh-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
