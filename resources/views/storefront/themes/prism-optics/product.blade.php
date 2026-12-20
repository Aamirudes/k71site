@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('prism-optics', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Prism Optics');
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
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/prism-optics/css/prism-optics.css') }}?v=2">
<div class="t-prism-optics"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="prism"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header po-hdr">
            <div class="po-hdr-in">
                <a href="{{ $storeUrl }}" style="font-size:13px;font-weight:600;color:var(--k-accent);">← Index</a>
                <a href="{{ $storeUrl }}" class="po-brand">◈ {{ $brandName }}</a>
                <button type="button" class="po-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </div>
        </header>
        <div class="po-pdp-band">
            <div class="po-pdp-band-in">
                <div><span class="po-reticle">{{ $product->category?->name ?? 'OPTICAL SPEC' }}</span><h1 style="font-size:clamp(28px,4vw,44px);margin:10px 0 0;letter-spacing:-.02em;">{{ $product->title }}</h1></div>
                <div id="k3d-pdp-price" style="font-family:'IBM Plex Mono',monospace;font-size:32px;font-weight:600;color:var(--k-accent);">₹{{ number_format($effPaise/100,0) }}</div>
            </div>
        </div>
        <main class="po-pdp-body">
            <div>
                <div class="po-pdp-sq">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
                @if(count($imgs)>1)<div style="display:flex;gap:8px;margin-top:10px;overflow-x:auto;">@foreach($imgs as $idx=>$im)<button type="button" class="po-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:62px;height:62px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
            </div>
            <div style="background:#fff;border:1px solid var(--k-line);border-radius:10px;padding:28px;align-self:start;">
                <div style="font-family:'IBM Plex Mono',monospace;font-size:11px;color:var(--k-accent);margin-bottom:14px;">CONFIGURATION &amp; ORDER</div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ')?:'STD'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="po-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" class="po-bag" style="width:100%;padding:14px;margin-bottom:10px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Add Instrument to Bag →':'Sold Out' }}</button>
                <button type="button" class="po-vbtn" style="width:100%;padding:12px;margin-bottom:20px;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>Direct Checkout</button>
                <div style="border-top:1px solid var(--k-line);padding-top:16px;font-size:14px;line-height:1.75;color:var(--k-muted);">{!! nl2br(e($product->description ?: 'Calibrated optical precision from ' . $brandName . '.')) !!}</div>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>