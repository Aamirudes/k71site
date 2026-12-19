@php
    $lbService = app(\App\Services\Storefront\Themes\LibasThemeService::class);
    $lbPayload = $lbService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $lbPayload['settings'];

    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Libas');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '/';
    $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = (int) (($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price);
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;
    $discount = $hasSale ? (int) round((($cmpPaise - $effectivePaise) / $cmpPaise) * 100) : 0;

    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,500;6..96,600;6..96,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/libas/css/libas.css') }}?v=1">

<div class="lb-root"
     style="--lb-plum: {{ $s['primary_plum'] }}; --lb-blush: {{ $s['footer_blush'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}">

    @if(!empty($s['flash_bar_enabled']))
        <div class="lb-flash-bar">
            <span class="lb-flash-label">{{ $s['flash_bar_text'] }}</span>
            <div class="lb-countdown">
                <div class="lb-cd-unit"><span class="lb-cd-box" id="lb-cd-h">05</span><span class="lb-cd-sub">hrs</span></div>
                <span class="lb-cd-sep">:</span>
                <div class="lb-cd-unit"><span class="lb-cd-box" id="lb-cd-m">12</span><span class="lb-cd-sub">mins</span></div>
                <span class="lb-cd-sep">:</span>
                <div class="lb-cd-unit"><span class="lb-cd-box" id="lb-cd-s">40</span><span class="lb-cd-sub">secs</span></div>
            </div>
        </div>
    @endif

    <header class="lb-header">
        <div class="lb-header-inner">
            <div class="lb-h-left">
                <a href="{{ $storeUrl }}" class="lb-h-btn" aria-label="Back to store">
                    <span>‹</span> <span class="lb-h-btn-label">STORE</span>
                </a>
            </div>
            <a href="{{ $storeUrl }}" class="lb-brand">{{ $brandName }}</a>
            <div class="lb-h-right">
                <button type="button" class="lb-h-btn lb-cart-wrap"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                        aria-label="Shopping Bag">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    <span class="lb-cart-badge" data-lb-cart-count>{{ $bagCount }}</span>
                </button>
            </div>
        </div>
    </header>

    <main class="lb-pdp-wrap">
        <nav class="lb-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ $storeUrl }}">Home</a>
            <span>/</span>
            <span>{{ $product->title }}</span>
        </nav>

        <div class="lb-pdp-grid">
            {{-- Left: 2×2 Editorial Image Grid --}}
            <div class="lb-pdp-gallery">
                @if(count($imgs) > 0)
                    @foreach(array_slice($imgs, 0, 4) as $idx => $imgUrl)
                        <div class="lb-pdp-img-tile">
                            <img src="{{ $imgUrl }}" alt="{{ $product->title }} view {{ $idx + 1 }}" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                        </div>
                    @endforeach
                @else
                    <div class="lb-pdp-img-tile" style="display:flex;align-items:center;justify-content:center;color:#71006A;font-family:var(--lb-display);font-size:24px;">
                        {{ $brandName }}
                    </div>
                @endif
            </div>

            {{-- Right: Sticky Plum Buy Box --}}
            <div class="lb-pdp-buy">
                <h1 class="lb-pdp-title">{{ $product->title }}</h1>
                @if(!empty($product->sku))
                    <div class="lb-pdp-sku">Sku: {{ $product->sku }}</div>
                @endif

                <div class="lb-pdp-price">
                    @if($hasSale)
                        <s>₹{{ number_format($cmpPaise / 100, 0) }}</s>
                    @endif
                    <strong id="lb-pdp-price-val">₹{{ number_format($effectivePaise / 100, 0) }}</strong>
                    @if($hasSale && $discount > 0)
                        <span class="lb-pdp-off">{{ $discount }}%OFF</span>
                    @endif
                    <span class="lb-pdp-tax">Inclusive Of All Taxes</span>
                </div>

                @if($variants->isNotEmpty())
                    <div style="font-size:13px;font-weight:700;margin-bottom:6px;">Size:</div>
                    <div class="lb-size-list">
                        @foreach($variants as $v)
                            @php
                                $vLabel = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'Onesize';
                                $vPrice = (int) (($v->price_override > 0) ? $v->price_override : $product->base_price);
                            @endphp
                            <button type="button"
                                    class="lb-size-option {{ $firstVariant && $firstVariant->id === $v->id ? 'is-selected' : '' }}"
                                    data-lb-variant
                                    data-variant="{{ $v->id }}"
                                    data-price="₹{{ number_format($vPrice / 100, 0) }}">
                                <span class="lb-size-option-top">{{ $vLabel }}</span>
                                <span class="lb-size-option-sub">🚚 Express dispatch in 48 hrs</span>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="lb-size-list">
                        <div class="lb-size-option is-selected">
                            <span class="lb-size-option-top">Onesize</span>
                            <span class="lb-size-option-sub">🚚 Express dispatch in 48 hrs</span>
                        </div>
                    </div>
                @endif

                <div class="lb-pdp-actions">
                    <button type="button"
                            id="lb-pdp-atc-btn"
                            class="lb-pdp-atc"
                            data-lb-atc
                            data-demo="0"
                            data-product-id="{{ $product->id }}"
                            data-variant-id="{{ $firstVariant?->id ?? '' }}">
                        ADD TO CART
                    </button>
                    <button type="button" class="lb-pdp-wish" aria-label="Wishlist">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7-4.5-9.5-8.5C.5 9 2.5 5 6.5 5c2.2 0 3.7 1.1 5.5 3 1.8-1.9 3.3-3 5.5-3 4 0 6 4 4 7.5C19 16.5 12 21 12 21z"/></svg>
                    </button>
                </div>

                <div class="lb-deliv-row">
                    <div class="lb-deliv-card">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#71006A" stroke-width="2"><path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>
                        <span><strong>Express</strong> Shipping</span>
                    </div>
                    <div class="lb-deliv-card">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#71006A" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
                        <span>Cash on Delivery</span>
                    </div>
                </div>

                <div class="lb-accordion">
                    <details open>
                        <summary>PRODUCT INFORMATION <span>⌄</span></summary>
                        <div class="lb-accordion-body">
                            {!! nl2br(e($product->description ?: 'Crafted for festive celebrations and effortless everyday elegance.')) !!}
                        </div>
                    </details>
                    <details>
                        <summary>MATERIAL & CARE <span>⌄</span></summary>
                        <div class="lb-accordion-body">
                            Dry clean recommended or gentle cold hand wash separately. Iron on low heat on the reverse side.
                        </div>
                    </details>
                    <details>
                        <summary>SPECIFICATIONS <span>⌄</span></summary>
                        <div class="lb-accordion-body">
                            Sold directly by <strong>{{ $brandName }}</strong>. Easy returns & exchanges on eligible orders.
                        </div>
                    </details>
                </div>
            </div>
        </div>
    </main>

    <footer class="lb-footer">
        <div class="lb-footer-inner">
            <div>
                <h3>{{ $brandName }}</h3>
                <p style="font-size:13px;line-height:1.6;">© {{ date('Y') }} {{ $brandName }}. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <div class="lb-toast" id="lb-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/libas/js/libas.js') }}?v=1" defer></script>
