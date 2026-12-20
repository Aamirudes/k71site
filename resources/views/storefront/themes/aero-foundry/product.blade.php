@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('aero-foundry', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Aero Foundry');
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
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/aero-foundry/css/aero-foundry.css') }}?v=2">
<div class="t-aero-foundry"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="rotor"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <div class="af-hdr-wrap">
            <header class="k3d-header af-hdr">
                <a href="{{ $storeUrl }}" style="font-size:12px;color:var(--k-accent);font-weight:700;">← Store</a>
                <a href="{{ $storeUrl }}" class="af-brand">{{ $brandName }}</a>
                <button type="button" class="af-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag · <span data-k3d-bag>{{ $bagCount }}</span></button>
            </header>
        </div>
        <main class="af-pdp-bento">
            <div class="af-tile" style="padding:14px;overflow:hidden;">
                <div style="aspect-ratio:1/1;border-radius:16px;overflow:hidden;background:#0D1117;display:flex;align-items:center;justify-content:center;">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" style="width:100%;height:100%;object-fit:cover;" alt="{{ $product->title }}">@endif</div>
                @if(count($imgs)>1)<div style="display:flex;gap:8px;margin-top:10px;overflow-x:auto;">@foreach($imgs as $idx=>$im)<button type="button" class="af-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:58px;height:58px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
            </div>
            <div style="display:flex;flex-direction:column;gap:16px;">
                <div class="af-tile">
                    <span style="font-size:11px;color:var(--k-accent);letter-spacing:.18em;text-transform:uppercase;font-weight:700;">{{ $product->category?->name ?? 'Aero Module' }}</span>
                    <h1 style="font-family:var(--k-hfont);font-size:clamp(28px,4vw,42px);margin:8px 0;">{{ $product->title }}</h1>
                    <div id="k3d-pdp-price" style="font-size:28px;font-weight:700;color:var(--k-accent);">₹{{ number_format($effPaise/100,0) }}</div>
                </div>
                <div class="af-tile">
                    @if($variants->isNotEmpty())<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ')?: 'STD'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="af-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                    <button type="button" class="af-cta" style="width:100%;justify-content:center;margin-bottom:10px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock ? 'Add Module to Bag' : 'Sold Out' }}</button>
                    <button type="button" class="af-vbtn" style="width:100%;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>Instant Checkout</button>
                </div>
                <div class="af-tile" style="font-size:14px;line-height:1.7;color:var(--k-muted);">{!! nl2br(e($product->description ?: 'Precision engineered by ' . $brandName . '.')) !!}</div>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>