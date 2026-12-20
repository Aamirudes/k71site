@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('starlight-keepsake', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Starlight Keepsake');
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
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/starlight-keepsake/css/starlight-keepsake.css') }}?v=2">
<div class="t-starlight-keepsake"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="lantern"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer" style="padding:0 16px;">
        <header class="k3d-header sk-hdr">
            <a href="{{ $storeUrl }}" style="font-size:12px;color:var(--k-accent);">← Keepsakes</a>
            <a href="{{ $storeUrl }}" class="sk-brand">✦ {{ $brandName }}</a>
            <button type="button" class="sk-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <main class="sk-pdp-card">
            <div class="sk-pdp-img">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
            <div style="padding:34px 28px;display:flex;flex-direction:column;justify-content:center;gap:14px;">
                <span style="font-size:10px;letter-spacing:.26em;color:var(--k-accent);text-transform:uppercase;">{{ $product->category?->name ?? 'Personalized Keepsake' }}</span>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(30px,4vw,44px);margin:0;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:26px;font-weight:700;color:var(--k-accent);">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:8px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'Edition'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="sk-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" class="sk-atc" style="padding:14px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Add Keepsake to Bag ✦':'Sold Out' }}</button>
                <p style="font-size:14px;line-height:1.75;color:var(--k-muted);margin:8px 0 0;">{!! nl2br(e($product->description ?: 'Personalized and gift-ready from ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>