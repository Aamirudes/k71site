@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('matcha-atelier', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Matcha Atelier');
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
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/matcha-atelier/css/matcha-atelier.css') }}?v=2">
<div class="t-matcha-atelier"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="zenrings"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer ma-shell">
        <aside class="k3d-header ma-rail">
            <a href="{{ $storeUrl }}" class="ma-brand">{{ $brandName }}</a>
            <nav class="ma-links"><a href="{{ $storeUrl }}">← Back</a></nav>
            <button type="button" class="ma-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}"><span data-k3d-bag>{{ $bagCount }}</span></button>
        </aside>
        <main class="ma-pdp">
            <div class="ma-pdp-left">
                <a href="{{ $storeUrl }}" style="font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:var(--k-accent);display:inline-block;margin-bottom:24px;">← Collection</a>
                <h1 style="font-family:var(--k-hfont);font-size:clamp(36px,5vw,56px);font-weight:400;line-height:1.02;margin:0 0 12px;">{{ $product->title }}</h1>
                <div id="k3d-pdp-price" style="font-size:20px;color:var(--k-accent);margin-bottom:24px;">₹{{ number_format($effPaise/100,0) }}</div>
                @if($variants->isNotEmpty())
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:24px;">
                        @foreach($variants as $v)
                            @php $vl = collect([$v->size,$v->color,$v->title])->filter()->unique()->implode(' / ') ?: 'Tin'; $vp = (int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp
                            <button type="button" class="ma-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id ? 'is-on' : '' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>
                        @endforeach
                    </div>
                @endif
                <button type="button" class="ma-cta" style="width:100%;justify-content:center;background:var(--k-accent);color:#EEF1EA;margin-bottom:10px;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock ? 'Add to Tea Bag' : 'Restocking' }}</button>
                <div style="margin-top:26px;border-top:1px solid var(--k-line);padding-top:16px;font-size:13px;line-height:1.8;color:var(--k-muted);">{!! nl2br(e($product->description ?: 'Stone-milled and sealed in small batches by ' . $brandName . '.')) !!}</div>
            </div>
            <div class="ma-pdp-stack">
                @forelse($imgs as $im)<img src="{{ $im }}" alt="{{ $product->title }}">@empty<div class="ma-media" style="aspect-ratio:3/4;">{{ substr($product->title,0,1) }}</div>@endforelse
            </div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>