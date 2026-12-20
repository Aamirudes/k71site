@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('velvet-ribbon', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Velvet Ribbon');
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
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,700;1,500&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/velvet-ribbon/css/velvet-ribbon.css') }}?v=2">
<div class="t-velvet-ribbon"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="ribbonbox"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header vr-hdr">
            <div class="vr-hdr-in">
                <a href="{{ $storeUrl }}" style="font-size:11px;letter-spacing:.18em;color:var(--k-accent);">← Hampers</a>
                <a href="{{ $storeUrl }}" class="vr-brand">{{ $brandName }}</a>
                <button type="button" class="vr-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag · <span data-k3d-bag>{{ $bagCount }}</span></button>
            </div>
        </header>
        <main class="vr-pdp">
            <div class="vr-oval" style="margin-bottom:26px;"><div class="vr-oval-in">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div></div>
            @if(count($imgs)>1)<div style="display:flex;justify-content:center;gap:8px;margin-bottom:22px;">@foreach($imgs as $idx=>$im)<button type="button" class="vr-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:54px;height:54px;overflow:hidden;border-radius:999px;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>@endforeach</div>@endif
            <span style="font-size:10px;letter-spacing:.26em;color:var(--k-accent);text-transform:uppercase;">{{ $product->category?->name ?? 'Bespoke Gift' }}</span>
            <h1 style="font-family:var(--k-hfont);font-size:clamp(34px,5vw,52px);font-style:italic;margin:8px 0;">{{ $product->title }}</h1>
            <div id="k3d-pdp-price" style="font-size:24px;color:var(--k-accent);margin-bottom:20px;">₹{{ number_format($effPaise/100,0) }}</div>
            <div style="background:#2B151D;border:1px solid var(--k-line);padding:26px;max-width:540px;margin:0 auto;">
                @if($variants->isNotEmpty())<div style="display:flex;justify-content:center;flex-wrap:wrap;gap:8px;margin-bottom:18px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ')?:'Box'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="vr-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" class="vr-atc" style="width:100%;padding:14px;margin-bottom:10px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Wrap & Add to Bag':'Sold Out' }}</button>
                <div style="font-size:11px;color:var(--k-accent);margin:12px 0;">✦ Includes complimentary wax-sealed greeting card</div>
                <p style="font-size:13px;line-height:1.8;color:var(--k-muted);margin:12px 0 0;">{!! nl2br(e($product->description ?: 'Ribbon-wrapped with care by ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>