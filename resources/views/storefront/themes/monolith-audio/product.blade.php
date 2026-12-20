@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('monolith-audio', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Monolith Audio');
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
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Inter:wght@500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/monolith-audio/css/monolith-audio.css') }}?v=2">
<div class="t-monolith-audio"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="waveform"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header mo-hdr">
            <a href="{{ $storeUrl }}" class="mo-rec"><span class="mo-dot"></span>← {{ strtoupper($brandName) }}</a>
            <button type="button" class="mo-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG [<span data-k3d-bag>{{ $bagCount }}</span>]</button>
        </header>
        <div class="mo-pdp-strip">
            <strong style="text-transform:uppercase;">{{ $product->title }}</strong>
            <span id="k3d-pdp-price" style="color:var(--k-accent);font-weight:700;">₹{{ number_format($effPaise/100,0) }}</span>
            <span style="color:var(--k-muted);">{{ $inStock?'READY':'WAIT' }}</span>
        </div>
        <main class="mo-pdp-stage">
            <div class="mo-pdp-sq">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
            @if(count($imgs)>1)<div style="display:flex;gap:6px;margin-top:8px;">@foreach($imgs as $idx=>$im)<button type="button" class="mo-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:54px;height:54px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
        </main>
        <div class="mo-deck">
            <div class="mo-deck-bar">
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    @forelse($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'STD'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="mo-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@empty<span style="font-family:var(--k-hfont);font-size:11px;color:var(--k-muted);">UNIT 01</span>@endforelse
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="mo-bag" style="padding:12px 24px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'ADD UNIT +':'OUT' }}</button>
                    <button type="button" class="mo-vbtn" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>CHECKOUT</button>
                </div>
            </div>
            <p style="font-size:14px;line-height:1.75;color:var(--k-muted);margin-top:24px;">{!! nl2br(e($product->description ?: 'Reference-grade audio hardware from ' . $brandName . '.')) !!}</p>
        </div>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>