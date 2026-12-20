@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('amber-apothecary', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Amber Apothecary');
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
<link href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=IBM+Plex+Mono:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/amber-apothecary/css/amber-apothecary.css') }}?v=2">
<div class="t-amber-apothecary"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="apothecary"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer" style="padding:0 16px;">
        <header class="k3d-header aa-hdr">
            <div class="aa-hdr-in">
                <a href="{{ $storeUrl }}" style="font-size:11px;color:var(--k-accent);">← Index</a>
                <a href="{{ $storeUrl }}" class="aa-brand">{{ $brandName }}</a>
                <button type="button" class="aa-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">PARCEL [<span data-k3d-bag>{{ $bagCount }}</span>]</button>
            </div>
        </header>
        <main class="aa-pdp-frame">
            <div>
                <div class="aa-media" style="aspect-ratio:4/5;border:1px solid var(--k-line);">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
                @if(count($imgs)>1)<div style="display:flex;gap:6px;margin-top:8px;">@foreach($imgs as $idx=>$im)<button type="button" class="aa-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:54px;height:54px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
            </div>
            <div>
                <div style="font-size:10px;letter-spacing:.22em;color:var(--k-accent);border-bottom:2px solid var(--k-accent);padding-bottom:6px;">SPECIMEN № {{ $product->id }}</div>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(26px,3.6vw,38px);margin:14px 0 10px;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:24px;font-weight:700;color:var(--k-accent);margin-bottom:16px;">₹{{ number_format($effPaise/100,0) }}</div>
                <div class="aa-rx-row"><span>CLASS</span><strong>{{ $product->category?->name ?? 'Botanical' }}</strong></div>
                <div class="aa-rx-row" style="margin-bottom:18px;"><span>DISPENSE</span><strong>{{ $inStock?'IN STOCK':'PREPARING' }}</strong></div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:18px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'100ml'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="aa-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" class="aa-bag" style="width:100%;padding:14px;margin-bottom:8px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Add to Parcel →':'Preparing' }}</button>
                <p style="font-size:12px;line-height:1.85;color:var(--k-muted);margin:18px 0 0;">{!! nl2br(e($product->description ?: 'Apothecary grade preparation from ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>