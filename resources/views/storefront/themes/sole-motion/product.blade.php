@php
    $smService = app(\App\Services\Storefront\Themes\SoleMotionThemeService::class);
    $smPayload = $smService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $smPayload['settings'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'SOLE MOTION');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '/';
    $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $requiresChoice = $variants->count() > 1;
    $singleVariant = $variants->count() === 1 ? $variants->first() : null;
    $effectivePaise = (int) (($singleVariant && $singleVariant->price_override > 0) ? $singleVariant->price_override : $product->base_price);
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;
    $inStock = $variants->isNotEmpty() ? $variants->sum('stock') > 0 : ((int) ($product->total_stock ?? 0) > 0 || $product->total_stock === null);
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/sole-motion/css/sole-motion.css') }}?v=1">

<div class="sm-root"
     data-animation="{{ $s['animation_intensity'] }}"
     style="--sm-lime: {{ $s['accent_lime'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    <div class="sm-layer">
        <header class="sm-header is-scrolled">
            <a href="{{ $storeUrl }}" class="sm-brand">{{ $brandName }}</a>
            <div class="sm-h-actions">
                <button type="button" class="sm-icon-btn"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }">
                    BAG <span class="sm-bag-num" data-sm-bag>{{ $bagCount }}</span>
                </button>
            </div>
        </header>

        <main class="sm-pdp">
            <div class="sm-mono-label" style="color:var(--sm-titanium);margin-bottom:22px;">
                <a href="{{ $storeUrl }}" style="color:var(--sm-lime);">← SNEAKER WALL</a> / {{ strtoupper($product->title) }}
            </div>

            <div class="sm-pdp-grid">
                <div>
                    <div class="sm-pdp-frame">
                        @if(!empty($imgs[0]))
                            <img id="sm-pdp-main-img" src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                        @else
                            <span style="font-family:var(--sm-display);font-size:64px;color:rgba(244,245,246,.16);">{{ strtoupper($brandName) }}</span>
                        @endif
                    </div>
                    @if(count($imgs) > 1)
                        <div class="sm-pdp-thumbs">
                            @foreach($imgs as $idx => $imgUrl)
                                <button type="button" class="sm-pdp-thumb {{ $idx === 0 ? 'is-on' : '' }}" data-sm-thumb="{{ $imgUrl }}">
                                    <img src="{{ $imgUrl }}" alt="{{ $product->title }} angle {{ $idx + 1 }}">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <span class="sm-mono-label">{{ $product->category?->name ?? 'FOOTWEAR' }}</span>
                    <h1 class="sm-pdp-title">{{ $product->title }}</h1>

                    <div style="display:flex;align-items:baseline;gap:12px;margin-bottom:22px;">
                        <span style="font-size:26px;font-weight:700;" id="sm-pdp-price">₹{{ number_format($effectivePaise / 100, 0) }}</span>
                        @if($hasSale)
                            <s style="color:var(--sm-titanium);">₹{{ number_format($cmpPaise / 100, 0) }}</s>
                        @endif
                    </div>

                    @if($variants->isNotEmpty())
                        <div class="sm-mono-label" style="color:var(--sm-titanium);">SELECT SIZE / COLOR</div>
                        <div class="sm-vlist">
                            @foreach($variants as $v)
                                @php
                                    $vLabel = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'OS';
                                    $vPrice = (int) (($v->price_override > 0) ? $v->price_override : $product->base_price);
                                    $vAvail = (int) ($v->stock ?? 0) > 0;
                                @endphp
                                <button type="button"
                                        class="sm-vbtn {{ !$requiresChoice && $singleVariant && $singleVariant->id === $v->id ? 'is-on' : '' }}"
                                        data-sm-variant="{{ $v->id }}"
                                        data-price="₹{{ number_format($vPrice / 100, 0) }}"
                                        @if(!$vAvail) disabled title="Unavailable" @endif>
                                    {{ $vLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">
                        <button type="button" class="sm-btn-lime" style="width:100%;"
                                data-sm-atc data-sm-pdp-action data-demo="0"
                                data-product-id="{{ $product->id }}"
                                data-variant-id="{{ $singleVariant?->id ?? '' }}"
                                data-require-variant="{{ $requiresChoice ? '1' : '0' }}"
                                @if(!$inStock) disabled @endif>
                            {{ $inStock ? 'ADD TO BAG →' : 'OUT OF STOCK' }}
                        </button>
                        <button type="button" class="sm-btn-outline" style="width:100%;"
                                data-sm-atc data-sm-pdp-action data-buy-now="1" data-demo="0"
                                data-product-id="{{ $product->id }}"
                                data-variant-id="{{ $singleVariant?->id ?? '' }}"
                                data-require-variant="{{ $requiresChoice ? '1' : '0' }}"
                                @if(!$inStock) disabled @endif>
                            BUY NOW
                        </button>
                    </div>

                    <div style="border-top:1px solid var(--sm-line);padding-top:18px;font-size:14px;line-height:1.7;color:var(--sm-titanium);">
                        {!! nl2br(e($product->description ?: 'Sold directly by ' . $brandName . '. Verified stock and pricing.')) !!}
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div class="sm-toast" id="sm-toast" role="status" aria-live="polite"></div>
</div>

<script defer src="{{ asset('themes/sole-motion/js/sole-motion.js') }}?v=1"></script>
