@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('brutalist-loft', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Brutalist Loft');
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
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=IBM+Plex+Mono:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/brutalist-loft/css/brutalist-loft.css') }}?v=2">
<div class="t-brutalist-loft"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="monoliths"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header bl-hdr">
            <a href="{{ $storeUrl }}" class="bl-cell-hdr" style="font-family:var(--k-hfont);font-size:16px;">← {{ $brandName }}</a>
            <div class="bl-search-cell" style="align-items:center;padding:0 16px;font-size:11px;">DRAWING № {{ $product->id }}</div>
            <button type="button" class="bl-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG [<span data-k3d-bag>{{ $bagCount }}</span>]</button>
        </header>
        <div class="bl-pdp-bar">
            <span style="color:var(--k-accent);font-weight:700;">FIG. {{ $product->id }}</span>
            <strong style="font-family:var(--k-hfont);text-transform:uppercase;">{{ $product->title }}</strong>
            <span id="k3d-pdp-price" style="font-weight:700;border-right:0;">₹{{ number_format($effPaise/100,0) }}</span>
        </div>
        <main class="bl-pdp-split">
            <div class="bl-pdp-img">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
            <div style="padding:28px 24px;background:#F4F1EC;display:flex;flex-direction:column;gap:18px;">
                @if(count($imgs)>1)<div style="display:flex;gap:8px;flex-wrap:wrap;">@foreach($imgs as $idx=>$im)<button type="button" class="bl-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:54px;height:54px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
                <div style="font-size:11px;border-top:2px solid #1A1816;border-bottom:2px solid #1A1816;padding:12px 0;display:flex;justify-content:space-between;"><span>STATUS</span><strong style="color:var(--k-accent);">{{ $inStock?'IN STUDIO':'COMMISSION' }}</strong></div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:6px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'STD'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="bl-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" class="bl-bag" style="width:100%;padding:16px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'ADD OBJECT TO BAG →':'SOLD OUT' }}</button>
                <button type="button" class="bl-atc" style="margin:0;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>DIRECT ORDER</button>
                <p style="font-size:12px;line-height:1.8;color:var(--k-muted);margin:0;">{!! nl2br(e($product->description ?: 'Cast and fabricated for permanence by ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>