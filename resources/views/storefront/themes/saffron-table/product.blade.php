@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('saffron-table', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Saffron Table');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '/';
    $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $reqVar = $variants->count() > 1;
    $singleVar = $variants->count() === 1 ? $variants->first() : null;
    $effPaise = (int) (($singleVar && $singleVar->price_override > 0) ? $singleVar->price_override : $product->base_price);
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $inStock = $variants->isNotEmpty() ? $variants->sum('stock') > 0 : ((int) ($product->total_stock ?? 0) > 0 || $product->total_stock === null);
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,wght@0,500;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/saffron-table/css/saffron-table.css') }}?v=2">
<div class="t-saffron-table"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="turntable"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header st-hdr">
            <div class="st-hdr-in">
                <a href="{{ $storeUrl }}" style="font-size:12px;font-weight:700;color:var(--k-accent);">← Back to Pantry</a>
                <a href="{{ $storeUrl }}" class="st-brand">{{ $brandName }}</a>
                <button type="button" class="st-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Basket · <span data-k3d-bag>{{ $bagCount }}</span></button>
            </div>
        </header>
        <main class="st-pdp">
            <div>
                <div class="st-pdp-arch">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@else<span style="font-family:var(--k-hfont);font-size:72px;color:var(--k-accent);">{{ substr($product->title,0,1) }}</span>@endif</div>
                @if(count($imgs) > 1)
                    <div style="display:flex;justify-content:center;gap:10px;margin-top:14px;flex-wrap:wrap;">
                        @foreach($imgs as $idx => $im)
                            <button type="button" class="st-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:62px;height:62px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="st-pdp-sheet">
                <span class="st-eye">PANTRY RECIPE CARD · {{ $product->category?->name ?? 'Edition' }}</span>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(30px,4vw,44px);font-style:italic;line-height:1.08;margin:4px 0 12px;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:26px;font-weight:700;color:var(--k-accent);margin-bottom:18px;">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;">
                        @foreach($variants as $v)
                            @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Jar'; $vp = (int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp
                            <button type="button" class="st-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id ? 'is-on' : '' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>
                        @endforeach
                    </div>
                @endif
                <button type="button" class="st-cta" style="width:100%;justify-content:center;margin-bottom:10px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock ? 'Add to Basket →' : 'Sold Out' }}</button>
                <button type="button" class="st-atc" style="margin-bottom:22px;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>Buy Now</button>
                <div style="border-top:1px dashed var(--k-line);padding-top:16px;font-size:14px;line-height:1.75;color:var(--k-muted);">{!! nl2br(e($product->description ?: 'Packed fresh from ' . $brandName . '.')) !!}</div>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>