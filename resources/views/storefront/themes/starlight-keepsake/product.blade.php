@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('starlight-keepsake', $vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $pl['settings'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Starlight Keepsake — 3D Personalized Gifts');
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
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/starlight-keepsake/css/starlight-keepsake.css') }}?v=1">

<div class="t-starlight-keepsake" style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="lantern" data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark" data-k71-3d-intensity="subtle"
     data-csrf="{{ csrf_token() }}" data-cart-url="{{ route('cart.add') }}" data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-layer">
        <header class="k3d-header is-scrolled">
            <a href="{{ $storeUrl }}" class="k3d-brand">{{ \Illuminate\Support\Str::limit($brandName, 18, '') }}</a>
            <button type="button" class="k3d-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">
                BAG (<span data-k3d-bag>{{ $bagCount }}</span>)
            </button>
        </header>
        <main class="k3d-pdp">
            <div class="k3d-eye" style="margin-bottom:20px;"><a href="{{ $storeUrl }}">← Back to Store</a> / {{ $product->title }}</div>
            <div class="k3d-pdp-grid">
                <div>
                    <div class="k3d-pdp-img">
                        @if(!empty($imgs[0]))<img id="k3d-pdp-main" src="{{ $imgs[0] }}" alt="{{ $product->title }}">@else<span style="font-family:var(--k-hfont);font-size:64px;opacity:.25;">{{ substr($product->title, 0, 1) }}</span>@endif
                    </div>
                    @if(count($imgs) > 1)
                        <div style="display:flex;gap:8px;margin-top:10px;overflow-x:auto;">
                            @foreach($imgs as $idx => $im)
                                <button type="button" class="k3d-vbtn {{ $idx===0?'is-on':'' }}" style="padding:0;width:68px;height:68px;overflow:hidden;" data-k3d-thumb="{{ $im }}"><img src="{{ $im }}" style="width:100%;height:100%;object-fit:cover;"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div>
                    <span class="k3d-eye">{{ $product->category?->name ?? 'Signature' }}</span>
                    <h1 style="font-family:var(--k-hfont);font-size:clamp(34px,4.5vw,52px);line-height:1.02;margin:8px 0 14px;">{{ $product->title }}</h1>
                    <div style="font-size:26px;font-weight:700;margin-bottom:20px;" id="k3d-pdp-price">₹{{ number_format($effPaise / 100, 0) }}</div>
                    @if($variants->isNotEmpty())
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:22px;">
                            @foreach($variants as $v)
                                @php $vl = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'OS'; $vp = (int)(($v->price_override>0)?$v->price_override:$product->base_price); @endphp
                                <button type="button" class="k3d-vbtn {{ !$reqVar && $singleVar && $singleVar->id===$v->id ? 'is-on' : '' }}" data-k3d-variant="{{ $v->id }}" data-price="₹{{ number_format($vp/100,0) }}" @if((int)($v->stock??0)<=0) disabled @endif>{{ $vl }}</button>
                            @endforeach
                        </div>
                    @endif
                    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">
                        <button type="button" class="k3d-btn" style="width:100%;" data-k3d-atc data-k3d-pdp-btn data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id ?? '' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>{{ $inStock ? 'Add to Bag →' : 'Sold Out' }}</button>
                        <button type="button" class="k3d-btn-ghost" style="width:100%;" data-k3d-atc data-k3d-pdp-btn data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $singleVar?->id ?? '' }}" data-require-variant="{{ $reqVar?'1':'0' }}" @if(!$inStock) disabled @endif>Buy Now</button>
                    </div>
                    <div style="border-top:1px solid var(--k-line);padding-top:18px;font-size:14px;line-height:1.7;color:var(--k-muted);">{!! nl2br(e($product->description ?: 'Direct from ' . $brandName . '.')) !!}</div>
                </div>
            </div>
        </main>
    </div>
    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=1"></script>