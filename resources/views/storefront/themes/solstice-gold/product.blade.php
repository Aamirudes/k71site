@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('solstice-gold', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Solstice Gold');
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
<link href="https://fonts.googleapis.com/css2?family=Italiana&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/solstice-gold/css/solstice-gold.css') }}?v=2">
<div class="t-solstice-gold"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="solstice"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header sg-hdr">
            <a href="{{ $storeUrl }}" style="color:var(--k-accent);font-size:12px;letter-spacing:.18em;">← ATELIER</a>
            <a href="{{ $storeUrl }}" class="sg-brand">{{ $brandName }}</a>
            <button type="button" class="sg-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <div class="sg-pdp-band"><div style="max-width:1240px;margin:0 auto;font-size:11px;letter-spacing:.26em;color:var(--k-accent);text-transform:uppercase;">{{ $product->category?->name ?? 'High Gold' }} · Atelier Release</div></div>
        <main class="sg-pdp">
            <div style="background:#241911;border-top:3px solid var(--k-accent);padding:34px 28px;">
                <h1 style="font-family:var(--k-hfont);font-size:clamp(34px,5vw,56px);margin:0 0 12px;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:26px;color:var(--k-accent);margin-bottom:20px;">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'18K'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="sg-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" class="sg-bag" style="width:100%;padding:15px;font-size:12px;margin-bottom:18px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Acquire Piece →':'Sold Out' }}</button>
                <p style="font-size:14px;line-height:1.8;color:var(--k-muted);margin:0;">{!! nl2br(e($product->description ?: 'Cast in radiant gold by ' . $brandName . '.')) !!}</p>
            </div>
            <div class="sg-media" style="aspect-ratio:4/5;border:1px solid var(--k-line);">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>