@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('petal-serum', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Petal Serum');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '/';
    $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $reqVar = $variants->count() > 1;
    $singleVar = $variants->count() === 1 ? $variants->first() : null;
    $effPaise = (int) (($singleVar && $singleVar->price_override > 0) ? $singleVar->price_override : $product->base_price);
    $inStock = $variants->isNotEmpty() ? $variants->sum('stock') > 0 : ((int) ($product->total_stock ?? 0) > 0 || $product->total_stock === null);
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/petal-serum/css/petal-serum.css') }}?v=2">
<div class="t-petal-serum"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="droplets"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer" style="padding:12px 16px 0;">
        <header class="k3d-header ps-hdr">
            <a href="{{ $storeUrl }}" style="font-size:12px;color:var(--k-accent);font-weight:700;">← Routine</a>
            <a href="{{ $storeUrl }}" class="ps-brand">{{ $brandName }}</a>
            <button type="button" class="ps-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <main class="ps-pdp-box">
            <div>
                <div class="ps-pill-img" style="max-width:100%;border-radius:28px;border:0;box-shadow:none;background:#F7EAE7;">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
                @if(count($imgs)>1)<div style="display:flex;gap:8px;margin-top:12px;justify-content:center;">@foreach($imgs as $idx=>$im)<button type="button" class="ps-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:58px;height:58px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
            </div>
            <div style="align-self:center;">
                <span class="ps-chip" style="display:inline-block;margin-bottom:12px;">{{ $product->category?->name ?? 'Botanical Care' }}</span>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(32px,4.5vw,48px);margin:0 0 10px;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:26px;font-weight:700;color:var(--k-accent);margin-bottom:20px;">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'30ml'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="ps-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" class="ps-bag" style="width:100%;padding:14px;font-size:12px;margin-bottom:10px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Add to Routine →':'Sold Out' }}</button>
                <p style="font-size:14px;line-height:1.8;color:var(--k-muted);margin:18px 0 0;">{!! nl2br(e($product->description ?: 'Gentle cold-pressed formulation from ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>