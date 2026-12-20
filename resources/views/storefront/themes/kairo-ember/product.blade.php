@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('kairo-ember', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Kairo Ember');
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
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/kairo-ember/css/kairo-ember.css') }}?v=2">
<div class="t-kairo-ember"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="ember"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">    <div class="k3d-layer">
        <header class="k3d-header ke-hdr">
            <div class="ke-hdr-top">
                <a href="{{ $storeUrl }}" style="font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:var(--k-accent);">← Menu</a>
                <a href="{{ $storeUrl }}" class="ke-mark">{{ $brandName }}</a>
                <button type="button" class="ke-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">ORDER (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
            </div>
        </header>
        <section class="ke-pdp-banner">
            @if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@endif
            <div class="ke-pdp-banner-shade">
                <div style="max-width:820px;margin:0 auto;">
                    <span class="ke-hero-eye">{{ $product->category?->name ?? 'Tasting Course' }}</span>
                    <h1 style="font-family:var(--k-hfont);font-size:clamp(34px,6vw,64px);line-height:.95;margin:8px 0 0;">{{ $product->title }}</h1>
                </div>
            </div>
        </section>
        <main class="ke-pdp-card">
            @if(count($imgs) > 1)
                <div class="ke-pdp-thumbs">
                    @foreach($imgs as $idx => $im)
                        <button type="button" class="ke-pdp-thumb {{ $idx===0?'is-on':'' }}" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" alt=""></button>
                    @endforeach
                </div>
            @endif
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:baseline;gap:12px;border-bottom:1px solid var(--k-line);padding-bottom:16px;margin-bottom:18px;">
                <span style="font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:var(--k-muted);">{{ $inStock ? 'Available Tonight' : 'Sold Out' }}</span>
                <div id="k3d-pdp-price" style="font-family:var(--k-hfont);font-size:32px;color:var(--k-accent);">₹{{ number_format($effPaise/100, 0) }}</div>
            </div>
            @if($variants->isNotEmpty())
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
                    @foreach($variants as $v)
                        @php $vl = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'OS'; $vp = (int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp
                        <button type="button" class="ke-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id ? 'is-on' : '' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>
                    @endforeach
                </div>
            @endif
            <div class="ke-pdp-actions">
                <button type="button" class="ke-cta" style="justify-content:center;border:0;width:100%;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock ? 'Add Course to Order →' : 'Sold Out' }}</button>
                <button type="button" class="ke-row-btn" style="width:100%;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id??'' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>Instant Checkout</button>
            </div>
            <div style="font-size:15px;line-height:1.78;color:var(--k-muted);padding-top:16px;border-top:1px dashed var(--k-line);">{!! nl2br(e($product->description ?: 'Prepared fresh over binchotan flame by ' . $brandName . '.')) !!}</div>
        </main>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>