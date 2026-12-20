@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('sculpt-form', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Sculpt Form');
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
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@300;400;500&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/sculpt-form/css/sculpt-form.css') }}?v=2">
<div class="t-sculpt-form"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="museumtorus"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header sf-hdr">
            <a href="{{ $storeUrl }}" class="sf-bag">← Exhibition</a>
            <a href="{{ $storeUrl }}" class="sf-brand">{{ $brandName }}</a>
            <button type="button" class="sf-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <div class="sf-pdp-pedestal">
            <div class="sf-media" style="border:1px solid var(--k-line);">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
            @if(count($imgs)>1)<div style="display:flex;justify-content:center;gap:8px;margin-top:12px;">@foreach($imgs as $idx=>$im)<button type="button" class="sf-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:54px;height:54px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
        </div>
        <main class="sf-pdp-mono">
            <div>
                <span style="font-size:10px;letter-spacing:.28em;color:var(--k-accent);text-transform:uppercase;">Monograph · {{ $product->category?->name ?? 'Edition' }}</span>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(34px,5vw,52px);font-weight:300;margin:8px 0 14px;">{{ $product->title }}</h1>
                <p style="font-size:14px;line-height:1.9;color:var(--k-muted);margin:0;">{!! nl2br(e($product->description ?: 'Gallery-edition sculptural work presented by ' . $brandName . '.')) !!}</p>
            </div>
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div id="k3d-pdp-price" style="font-family:var(--k-hfont);font-size:32px;color:var(--k-accent);">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:8px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'Edition'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="sf-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" style="background:var(--k-accent);color:#121211;border:0;padding:14px;font-size:11px;letter-spacing:.24em;text-transform:uppercase;font-weight:600;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Acquire Object':'Reserved' }}</button>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>