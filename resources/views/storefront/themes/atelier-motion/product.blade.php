@php
    $amService = app(\App\Services\Storefront\Themes\AtelierMotionThemeService::class);
    $amPayload = $amService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $amPayload['settings'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'ATELIER MOTION');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '/';

    $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $requiresVariantChoice = $variants->count() > 1;
    $singleVariant = $variants->count() === 1 ? $variants->first() : null;
    $effectivePaise = (int) (($singleVariant && $singleVariant->price_override > 0) ? $singleVariant->price_override : $product->base_price);
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;
    $inStock = $variants->isNotEmpty() ? $variants->sum('stock') > 0 : ((int) ($product->total_stock ?? 0) > 0 || $product->total_stock === null);

    $approvedReviews = $product->relationLoaded('reviews') ? $product->reviews->where('is_approved', true) : collect();
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/atelier-motion/css/atelier-motion.css') }}?v=1">

<div class="am-root"
     data-am-mode="{{ $s['default_mode'] }}"
     data-animation="{{ $s['animation_intensity'] }}"
     style="--am-oxblood: {{ $s['accent_oxblood'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    <div class="am-content-layer">
        <header class="am-header is-scrolled">
            <div class="am-h-left">
                <a href="{{ $storeUrl }}" class="am-h-btn">← <span class="am-h-label">Collection</span></a>
            </div>
            <a href="{{ $storeUrl }}" class="am-brand">{{ $brandName }}</a>
            <div class="am-h-right">
                <button type="button" class="am-h-btn am-h-label" data-am-mode-toggle>
                    {{ $s['default_mode'] === 'dark' ? 'IVORY' : 'ESPRESSO' }}
                </button>
                <button type="button" class="am-h-btn"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }">
                    <span class="am-h-label">Bag</span>
                    <span class="am-bag-dot">(<span data-am-bag>{{ $bagCount }}</span>)</span>
                </button>
            </div>
        </header>

        <main class="am-pdp">
            <div style="font-size:10px;letter-spacing:.22em;text-transform:uppercase;color:var(--am-muted);margin-bottom:24px;">
                <a href="{{ $storeUrl }}">Collection</a> / {{ $product->title }}
            </div>

            <div class="am-pdp-grid">
                <div>
                    <div class="am-pdp-main">
                        @if(!empty($imgs[0]))
                            <img id="am-pdp-main-img" src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                        @else
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#F4EFE8;font-family:var(--am-display);font-style:italic;font-size:32px;padding:24px;text-align:center;">
                                {{ $brandName }}
                            </div>
                        @endif
                    </div>
                    @if(count($imgs) > 1)
                        <div class="am-pdp-thumbs">
                            @foreach($imgs as $idx => $imgUrl)
                                <button type="button" class="am-pdp-thumb {{ $idx === 0 ? 'is-on' : '' }}" data-am-thumb="{{ $imgUrl }}">
                                    <img src="{{ $imgUrl }}" alt="{{ $product->title }} view {{ $idx + 1 }}">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="am-pdp-buy">
                    <span class="am-eyebrow">{{ $product->category?->name ?? 'Garment Portrait' }}</span>
                    <h1 class="am-pdp-title">{{ $product->title }}</h1>

                    <div class="am-pdp-price">
                        <span id="am-pdp-price-val">₹{{ number_format($effectivePaise / 100, 0) }}</span>
                        @if($hasSale)
                            <s>₹{{ number_format($cmpPaise / 100, 0) }}</s>
                        @endif
                    </div>

                    @if($variants->isNotEmpty())
                        <div class="am-eyebrow">Select Size / Color</div>
                        <div class="am-variant-list">
                            @foreach($variants as $v)
                                @php
                                    $vLabel = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'Standard';
                                    $vPrice = (int) (($v->price_override > 0) ? $v->price_override : $product->base_price);
                                    $vAvail = (int) ($v->stock ?? 0) > 0;
                                @endphp
                                <button type="button"
                                        class="am-vbtn {{ !$requiresVariantChoice && $singleVariant && $singleVariant->id === $v->id ? 'is-on' : '' }}"
                                        data-am-variant="{{ $v->id }}"
                                        data-price="₹{{ number_format($vPrice / 100, 0) }}"
                                        @if(!$vAvail) disabled title="Out of stock" @endif>
                                    {{ $vLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <button type="button" class="am-btn-ink" style="width:100%;"
                                data-am-atc
                                data-am-pdp-action
                                data-demo="0"
                                data-product-id="{{ $product->id }}"
                                data-variant-id="{{ $singleVariant?->id ?? '' }}"
                                data-require-variant="{{ $requiresVariantChoice ? '1' : '0' }}"
                                @if(!$inStock) disabled @endif>
                            {{ $inStock ? 'Add to Bag' : 'Out of Stock' }}
                        </button>
                        <button type="button" class="am-btn-line" style="width:100%;"
                                data-am-atc
                                data-am-pdp-action
                                data-buy-now="1"
                                data-demo="0"
                                data-product-id="{{ $product->id }}"
                                data-variant-id="{{ $singleVariant?->id ?? '' }}"
                                data-require-variant="{{ $requiresVariantChoice ? '1' : '0' }}"
                                @if(!$inStock) disabled @endif>
                            Buy Now
                        </button>
                    </div>

                    <div class="am-acc">
                        <details open>
                            <summary>Details &amp; Silhouette <span>+</span></summary>
                            <div class="am-acc-body">
                                {!! nl2br(e($product->description ?: 'Presented by ' . $brandName . '.')) !!}
                            </div>
                        </details>
                        <details>
                            <summary>Shipping &amp; Returns <span>+</span></summary>
                            <div class="am-acc-body">
                                Dispatched directly from {{ $brandName }}. Eligible returns and size exchanges follow store policy.
                            </div>
                        </details>
                        @if($approvedReviews->isNotEmpty())
                            <details>
                                <summary>Client Reviews ({{ $approvedReviews->count() }}) <span>+</span></summary>
                                <div class="am-acc-body">
                                    @foreach($approvedReviews->take(5) as $rev)
                                        <div style="margin-bottom:12px;">
                                            <strong>★ {{ $rev->rating }}/5</strong> — {{ $rev->comment }}
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div class="am-toast" id="am-toast" role="status" aria-live="polite"></div>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script defer src="{{ asset('themes/atelier-motion/js/atelier-motion.js') }}?v=1"></script>
