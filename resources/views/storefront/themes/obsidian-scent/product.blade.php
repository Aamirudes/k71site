@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('obsidian-scent', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Obsidian Scent');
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
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/obsidian-scent/css/obsidian-scent.css') }}?v=2">
<div class="t-obsidian-scent"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="flacon"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header os-hdr">
            <a href="{{ $storeUrl }}" class="os-bag" style="border:0;">← Salon</a>
            <a href="{{ $storeUrl }}" class="os-brand">{{ $brandName }}</a>
            <button type="button" class="os-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <main class="os-pdp">
            <div class="os-pdp-img">@if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif</div>
            <div class="os-pdp-info">
                <span style="font-size:10px;letter-spacing:.3em;color:var(--k-accent);text-transform:uppercase;">Extrait de Parfum</span>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(38px,5vw,58px);font-weight:400;margin:8px 0;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:20px;color:var(--k-accent);margin-bottom:24px;">₹{{ number_format($effPaise/100,0) }}</div>
                <div class="os-tier" style="padding:12px 0;"><span>Top</span><span style="color:var(--k-muted);">Mineral Citrus</span></div>
                <div class="os-tier" style="padding:12px 0;"><span>Heart</span><span style="color:var(--k-muted);">Smoked Resin</span></div>
                <div class="os-tier" style="padding:12px 0;margin-bottom:24px;"><span>Base</span><span style="color:var(--k-muted);">Ambergris &amp; Woods</span></div>
                @if($variants->isNotEmpty())<div style="display:flex;gap:12px;margin-bottom:22px;flex-wrap:wrap;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'50ml'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="os-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" style="width:100%;background:var(--k-accent);color:#0A0909;border:0;padding:15px;font-size:11px;letter-spacing:.26em;text-transform:uppercase;font-weight:600;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Acquire Flacon':'Unavailable' }}</button>
                <p style="font-size:13px;line-height:1.85;color:var(--k-muted);margin-top:24px;">{!! nl2br(e($product->description ?: 'Composed and bottled in small runs by ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>