@php
    $p = app(\App\Services\Storefront\Themes\InspiredThemeDataService::class)->buildProductPayload($vendor, $product, 'uncode', $config ?? []);
@endphp
<link rel="stylesheet" href="{{ asset('themes/uncode/css/uncode.css') }}?v=1">
<div class="uc-root" data-k71-cart-url="{{ route('cart.add') }}" data-k71-csrf="{{ csrf_token() }}">
    <header class="uc-header">
        <a href="{{ $p['store_url'] }}" class="uc-brand">{{ $p['brand_name'] }}</a>
        <button type="button" class="uc-bag" onclick="window.openK71Cart ? window.openK71Cart() : location.href='{{ route('cart.index') }}'">Bag (<span data-k71-bag-count>{{ $p['bag_count'] }}</span>)</button>
    </header>
    <main class="uc-pdp">
        <div class="uc-pdp-img">@if(!empty($p['imgs'][0]))<img src="{{ $p['imgs'][0] }}" alt="{{ $product->title }}">@endif</div>
        <div style="display:flex;flex-direction:column;gap:20px;">
            <a href="{{ $p['store_url'] }}" style="font-size:11px;letter-spacing:0.14em;text-transform:uppercase;color:var(--uc-muted);">← Collection</a>
            <h1 style="font-family:'Instrument Serif',serif;font-size:40px;font-weight:400;margin:0;line-height:1.05;">{{ $product->title }}</h1>
            <div style="font-size:20px;"><span data-k71-pdp-price>{{ $p['price_formatted'] }}</span>@if($p['has_sale']) <s style="color:#999;font-size:15px;">{{ $p['compare_formatted'] }}</s>@endif</div>
            @if($p['variants']->isNotEmpty())
                <div data-k71-variant-group style="display:flex;flex-wrap:wrap;gap:8px;">
                    @foreach($p['variants'] as $v)
                        @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Standard'; $vp = '₹'.number_format((($v->price_override>0)?$v->price_override:$product->base_price)/100,0); @endphp
                        <button type="button" class="uc-v {{ $p['first_variant'] && $p['first_variant']->id === $v->id ? 'is-active' : '' }}" data-k71-variant data-variant-id="{{ $v->id }}" data-price="{{ $vp }}">{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <button type="button" class="uc-btn-solid" data-k71-pdp-atc data-k71-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $p['first_variant']?->id ?? '' }}">Add to Bag</button>
            <p style="font-size:14px;line-height:1.8;color:var(--uc-muted);margin:0;">{!! nl2br(e($product->description ?: 'Presented in signature keepsake packaging.')) !!}</p>
        </div>
    </main>
    <div class="uc-toast" data-k71-toast></div>
</div>
<script src="{{ asset('themes/shared/inspired-cart.js') }}?v=1" defer></script>
