@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('chrome-garage', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Chrome Garage');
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
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/chrome-garage/css/chrome-garage.css') }}?v=2">
<div class="t-chrome-garage"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="chromehorizon"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header cg-hdr">
            <div class="cg-hdr-in">
                <a href="{{ $storeUrl }}" style="color:var(--k-accent);font-size:12px;letter-spacing:.16em;text-transform:uppercase;">← Garage</a>
                <a href="{{ $storeUrl }}" class="cg-brand">{{ $brandName }}</a>
                <button type="button" class="cg-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </div>
        </header>
        <main class="cg-pdp">
            <div class="cg-pdp-frame">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
            @if(count($imgs)>1)<div style="display:flex;justify-content:center;gap:8px;margin-bottom:20px;">@foreach($imgs as $idx=>$im)<button type="button" class="cg-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:62px;height:62px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
            <h1 style="font-family:var(--k-hfont);font-size:clamp(34px,5vw,56px);text-transform:uppercase;margin:0 0 8px;">{{ $product->title }}</h1>
            <div id="k3d-pdp-price" style="font-size:28px;font-weight:700;color:var(--k-accent);margin-bottom:24px;">₹{{ number_format($effPaise/100,0) }}</div>
            <div class="cg-pdp-bar">
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    @forelse($variants as $v)
                        @php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ')?: 'STD'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp
                        <button type="button" class="cg-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>
                    @empty
                        <span style="font-size:12px;color:var(--k-muted);letter-spacing:.14em;text-transform:uppercase;">Workshop Edition</span>
                    @endforelse
                </div>
                <button type="button" class="cg-cta" style="width:100%;justify-content:center;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock ? 'Add to Crate' : 'Sold Out' }}</button>
                <button type="button" class="cg-atc" style="margin:0;width:100%;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>Instant Order</button>
            </div>
            <p style="max-width:740px;margin:28px auto 0;font-size:15px;line-height:1.8;color:var(--k-muted);">{!! nl2br(e($product->description ?: 'Forged and finished in the ' . $brandName . ' workshop.')) !!}</p>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>