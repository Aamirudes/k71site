@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('chronos-tourbillon', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Chronos Tourbillon');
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
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/chronos-tourbillon/css/chronos-tourbillon.css') }}?v=2">
<div class="t-chronos-tourbillon"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="tourbillon"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header ct-hdr">
            <div class="ct-hdr-in">
                <a href="{{ $storeUrl }}" style="justify-self:start;font-size:10px;letter-spacing:.22em;color:var(--k-accent);">← COLLECTION</a>
                <a href="{{ $storeUrl }}" class="ct-crest"><small>XII</small>{{ $brandName }}</a>
                <button type="button" class="ct-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">VAULT (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </div>
        </header>
        <main class="ct-pdp">
            <div class="ct-dial"><div class="ct-dial-in">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div></div>
            <div>
                <span style="font-size:10px;letter-spacing:.3em;color:var(--k-accent);">REF. {{ $product->id }} · {{ strtoupper($product->category?->name ?? 'CALIBRE') }}</span>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(30px,4.5vw,48px);font-weight:400;margin:8px 0 12px;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-family:var(--k-hfont);font-size:26px;color:var(--k-accent);border-bottom:1px solid var(--k-line);padding-bottom:16px;margin-bottom:20px;">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'40mm'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="ct-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" style="width:100%;background:var(--k-accent);color:#08090C;border:0;padding:15px;font-family:var(--k-hfont);font-size:12px;letter-spacing:.2em;font-weight:700;margin-bottom:10px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'RESERVE TIMEPIECE':'ALLOCATED' }}</button>
                <p style="font-size:13px;line-height:1.85;color:var(--k-muted);margin:18px 0 0;">{!! nl2br(e($product->description ?: 'Individually assembled and regulated by ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>