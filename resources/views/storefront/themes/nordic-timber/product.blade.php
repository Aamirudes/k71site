@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('nordic-timber', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Nordic Timber');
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
<link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;1,6..72,400&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/nordic-timber/css/nordic-timber.css') }}?v=2">
<div class="t-nordic-timber"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="slats"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header nt-hdr">
            <a href="{{ $storeUrl }}" style="font-size:12px;color:var(--k-accent);">← Living</a>
            <a href="{{ $storeUrl }}" class="nt-brand">{{ $brandName }}</a>
            <button type="button" class="nt-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <main class="nt-pdp">
            <div style="display:grid;grid-template-columns:1fr;gap:14px;">
                @forelse($imgs as $im)<img src="{{ $im }}" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:14px;background:#EAE4DA;" alt="{{ $product->title }}">@empty<div class="nt-media" style="aspect-ratio:4/3;">{{ substr($product->title,0,1) }}</div>@endforelse
            </div>
            <div style="align-self:start;position:sticky;top:88px;">
                <span style="font-size:11px;letter-spacing:.18em;color:var(--k-accent);text-transform:uppercase;">{{ $product->category?->name ?? 'Living' }}</span>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(32px,4.5vw,48px);font-weight:400;margin:8px 0;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:22px;color:var(--k-ink);margin-bottom:22px;">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())<div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:22px;">@foreach($variants as $v)@php $vl=collect([$v->size,$v->color,$v->title])->filter()->unique()->implode('/')?:'Oak'; $vp=(int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp<button type="button" class="nt-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id?'is-on':'' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>@endforeach</div>@endif
                <button type="button" style="width:100%;background:var(--k-accent);color:#F6F3EE;border:0;border-radius:999px;padding:14px;font-size:12px;font-weight:600;margin-bottom:20px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock?'Add to Home':'Made to Order' }}</button>
                <p style="font-size:14px;line-height:1.85;color:var(--k-muted);margin:0;">{!! nl2br(e($product->description ?: 'Crafted from responsibly harvested timber by ' . $brandName . '.')) !!}</p>
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>