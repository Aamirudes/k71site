@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('apex-turbo', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Apex Turbo');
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
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/apex-turbo/css/apex-turbo.css') }}?v=2">
<div class="t-apex-turbo"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="windtunnel"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header ap-hdr">
            <a href="{{ $storeUrl }}" class="ap-brand">{{ $brandName }}</a>
            <button type="button" class="ap-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">PIT BAG [<span data-k3d-bag>{{ $bagCount }}</span>]</button>
        </header>
        <main class="ap-pdp">
            <div style="font-size:11px;color:var(--k-muted);margin-bottom:18px;"><a href="{{ $storeUrl }}" style="color:var(--k-accent);">← CATALOG</a> / SPEC SHEET</div>
            <div class="ap-pdp-grid">
                <div class="ap-vthumbs">
                    @foreach($imgs as $idx => $im)
                        <button type="button" class="ap-vt {{ $idx===0?'is-on':'' }}" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" alt=""></button>
                    @endforeach
                </div>
                <div class="ap-pdp-img">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
                <div class="ap-spec-box">
                    <span style="font-size:10px;color:var(--k-accent);letter-spacing:.2em;">// {{ strtoupper($product->category?->name ?? 'PART') }}</span>
                    <h1 style="font-family:var(--k-hfont);font-size:clamp(30px,4vw,44px);line-height:.96;margin:6px 0 12px;">{{ $product->title }}</h1>
                    <div id="k3d-pdp-price" style="font-size:24px;font-weight:700;color:var(--k-accent);">₹{{ number_format($effPaise/100,0) }}</div>
                    <table class="ap-spec-tbl">
                        <tr><td>STATUS</td><td>{{ $inStock ? 'IN STOCK' : 'WAITLIST' }}</td></tr>
                        <tr><td>GRADE</td><td>TRACK SPEC</td></tr>
                        <tr><td>DISPATCH</td><td>24–48 HRS</td></tr>
                    </table>
                    @if($variants->isNotEmpty())
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px;">
                            @foreach($variants as $v)
                                @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'STD'; $vp = (int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp
                                <button type="button" class="ap-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id ? 'is-on' : '' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>
                            @endforeach
                        </div>
                    @endif
                    <button type="button" class="ap-atc" style="margin-bottom:8px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock ? 'ADD TO BUILD →' : 'OUT OF STOCK' }}</button>
                    <button type="button" class="ap-vbtn" style="width:100%;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>FAST CHECKOUT</button>
                    <p style="font-size:12px;line-height:1.7;color:var(--k-muted);margin:16px 0 0;">{!! nl2br(e($product->description ?: 'Motorsport-tested hardware from ' . $brandName . '.')) !!}</p>
                </div>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>