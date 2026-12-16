@php
    $scService = app(\App\Services\Storefront\Themes\ScarfThemeService::class);
    $scPayload = $scService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), false);
    $scSettings = $scPayload['settings'];
    $scAccent = $scSettings['accent_color'] ?? '#F95B0F';

    $imgs = $product->images?->map(fn ($i) => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/') ? $i->path : asset('storage/' . $i->path))->values()->all() ?? [];
    if (empty($imgs)) {
        $imgs = ['/themes/odaline/demo/products/boots.webp'];
    }

    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = ($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price;
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;
    $discountPct = $hasSale ? (int) round((($cmpPaise - $effectivePaise) / $cmpPaise) * 100) : 0;

    $bagCount = auth()->check()
        ? \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : collect(session('guest_cart', []))->sum('quantity');

    $wishCount = auth()->check() ? \App\Models\Wishlist::where('user_id', auth()->id())->count() : 0;
    $moreFootwear = ($vendorProducts ?? $relatedProducts ?? collect())->where('id', '!=', $product->id)->take(3);
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/scarf/css/scarf.css') }}?v=1">

<div class="scarf-root" style="min-height:100dvh;--sc-orange:{{ $scAccent }};">
    <header class="sc-header">
        <div class="sc-container sc-header-inner">
            <a href="{{ $vendor->storefront_url }}" class="sc-brand-wrap">
                <span>{{ $scPayload['brand_name'] }}</span>
            </a>

            <nav class="sc-nav" aria-label="Product breadcrumb navigation">
                <a href="{{ $vendor->storefront_url }}">All Footwear</a>
                <a href="{{ $vendor->storefront_url }}#scarf-popular">Popular Picks</a>
                <a href="{{ $vendor->storefront_url }}#scarf-help">Sizing Support</a>
            </nav>

            <div class="sc-header-actions">
                <a href="{{ route('wishlist.index') }}" class="sc-icon-btn" aria-label="Wishlist">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-4.5-9-9.5C1.5 7.7 4.4 4.5 8 4.5c2 0 3.4 1 4 2.2.6-1.2 2-2.2 4-2.2 3.6 0 6.5 3.2 5 7-2 5-9 9.5-9 9.5Z"/></svg>
                    <span class="sc-badge">{{ $wishCount }}</span>
                </a>
                <button type="button" onclick="if(window.openK71Cart) window.openK71Cart(); else location.href='{{ route('cart.index') }}';"
                        class="sc-icon-btn" aria-label="Cart">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    <span class="sc-badge">{{ $bagCount }}</span>
                </button>
            </div>
        </div>
    </header>

    <main class="sc-pdp-main"
          x-data="{
            activeImg: @js($imgs[0]),
            variantId: '{{ $firstVariant?->id ?? '' }}',
            pricePaise: {{ (int) $effectivePaise }},
            selectedSize: '{{ $firstVariant ? ($firstVariant->size ?: $firstVariant->title) : 'UK 08' }}',
            qty: 1,
            adding: false,
            sizeChartOpen: false,
            async addCart(buyNow = false) {
                if (this.adding) return;
                this.adding = true;
                try {
                    const res = await fetch('{{ route('cart.add') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ product_id: {{ $product->id }}, variant_id: this.variantId || null, quantity: this.qty })
                    });
                    const d = await res.json();
                    if (d && d.success) {
                        if (buyNow) window.location.href = '{{ route('checkout.index') }}';
                        else if (window.openK71Cart) window.openK71Cart();
                        else window.location.href = '{{ route('cart.index') }}';
                    }
                } finally { this.adding = false; }
            }
          }">
        <div class="sc-container">
            <div class="text-xs text-neutral-500 mb-6 flex items-center gap-2">
                <a href="{{ $vendor->storefront_url }}" class="hover:underline text-neutral-800 font-semibold">{{ $scPayload['brand_name'] }}</a>
                <span>/</span>
                <span class="truncate">{{ $product->title }}</span>
            </div>

            <div class="sc-pdp-grid">
                {{-- Footwear Visual Gallery --}}
                <div class="space-y-3">
                    <div class="relative aspect-[4/5] rounded-2xl overflow-hidden bg-neutral-100">
                        @if($hasSale)
                            <span class="sc-sale-pill">Save {{ $discountPct }}%</span>
                        @endif
                        <img :src="activeImg" src="{{ $imgs[0] }}" alt="{{ $product->title }}" class="w-full h-full object-cover">
                    </div>

                    @if(count($imgs) > 1)
                        <div class="flex gap-3 overflow-x-auto pb-1">
                            @foreach($imgs as $thumb)
                                <button type="button" @click="activeImg = @js($thumb)"
                                        class="w-20 h-24 rounded-xl overflow-hidden border-2 flex-shrink-0 transition"
                                        :class="activeImg === @js($thumb) ? 'border-orange-500' : 'border-transparent'">
                                    <img src="{{ $thumb }}" alt="" class="w-full h-full object-cover">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Scarf Interactive Purchase Box --}}
                <div class="sc-popular-box" style="justify-content:flex-start;">
                    <div class="flex items-center gap-2 mb-3">
                        @if($hasSale)
                            <span class="sc-inline-sale mb-0">Sale</span>
                        @endif
                        <span class="text-xs font-semibold text-amber-500">★★★★★</span>
                        <span class="text-xs text-neutral-500">Verified Storefront Drop</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-bold text-neutral-900 leading-tight mb-3">{{ $product->title }}</h1>

                    <div class="flex items-baseline gap-3 mb-5">
                        <span class="text-2xl font-bold" style="color:var(--sc-orange);"
                              x-text="'₹' + (pricePaise / 100).toLocaleString('en-IN', {minimumFractionDigits:2})">
                            ₹{{ number_format($effectivePaise / 100, 2) }}
                        </span>
                        @if($hasSale)
                            <span class="text-sm text-neutral-400 line-through">₹{{ number_format($cmpPaise / 100, 2) }}</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-neutral-600">Footwear Size / Variant: <strong class="text-neutral-900" x-text="selectedSize"></strong></span>
                        <button type="button" @click="sizeChartOpen = !sizeChartOpen" class="text-xs font-semibold underline text-neutral-600 cursor-pointer">UK Size Guide</button>
                    </div>

                    @if($variants->isNotEmpty())
                        <div class="sc-size-row">
                            @foreach($variants as $v)
                                @php $lbl = trim((string) ($v->size ?: $v->title ?: 'Standard')); @endphp
                                <button type="button"
                                        @click="variantId = '{{ $v->id }}'; selectedSize = @js($lbl); pricePaise = {{ (int) ($v->price_override > 0 ? $v->price_override : $product->base_price) }};"
                                        class="sc-size-pill"
                                        :class="{ 'is-active': variantId == '{{ $v->id }}' }"
                                        @if((int) $v->stock <= 0) disabled style="opacity:0.4;text-decoration:line-through;" @endif>
                                    {{ $lbl }}
                                </button>
                            @endforeach
                        </div>
                    @else
                        <div class="sc-size-row">
                            @foreach(['UK 07', 'UK 08', 'UK 09', 'UK 10', 'UK 11'] as $sz)
                                <button type="button" @click="selectedSize = '{{ $sz }}'" class="sc-size-pill"
                                        :class="{ 'is-active': selectedSize === '{{ $sz }}' }">{{ $sz }}</button>
                            @endforeach
                        </div>
                    @endif

                    <div x-show="sizeChartOpen" x-cloak class="mb-4 p-3 rounded-xl bg-neutral-50 border border-neutral-200 text-xs text-neutral-600 space-y-1">
                        <div class="font-bold text-neutral-900">UK to Foot Length (CM)</div>
                        <div>UK 07 → 25.5 cm &nbsp;|&nbsp; UK 08 → 26.5 cm &nbsp;|&nbsp; UK 09 → 27.3 cm &nbsp;|&nbsp; UK 10 → 28.1 cm &nbsp;|&nbsp; UK 11 → 29.0 cm</div>
                    </div>

                    <div class="sc-qty-buy-row">
                        <div class="sc-qty-box">
                            <button type="button" @click="if (qty > 1) qty--" aria-label="Decrease quantity">−</button>
                            <span x-text="qty">1</span>
                            <button type="button" @click="qty++" aria-label="Increase quantity">+</button>
                        </div>
                        <button type="button" @click="addCart(false)" :disabled="adding" class="sc-btn-orange-soft">
                            <span x-text="adding ? 'Adding…' : 'Add to cart'">Add to cart</span>
                        </button>
                        <a href="{{ route('wishlist.index') }}" class="sc-icon-btn border border-neutral-200" aria-label="Save pair">♡</a>
                    </div>

                    <button type="button" @click="addCart(true)" :disabled="adding" class="sc-btn-orange-solid mb-5">Buy it now</button>

                    @if(!empty($product->description))
                        <div class="pt-4 border-t border-neutral-100 text-sm text-neutral-600 leading-relaxed">
                            {!! nl2br(e($product->description)) !!}
                        </div>
                    @endif

                    <div class="sc-trust-box mt-5" style="grid-template-columns:1fr;padding:16px;">
                        <div class="text-xs text-neutral-600"><strong>Fast Dispatch:</strong> Ships with protective footwear box directly from {{ $scPayload['brand_name'] }}.</div>
                        <div class="text-xs text-neutral-600"><strong>Size Confidence:</strong> Apply promo <strong>{{ $scSettings['promo_code'] }}</strong> on qualifying drops.</div>
                    </div>
                </div>
            </div>

            {{-- More Footwear From Shop --}}
            @if($moreFootwear->isNotEmpty())
                <section class="mt-16 pt-10 border-t border-neutral-100">
                    <h2 class="text-xl font-bold text-neutral-900 mb-6 text-center">Explore More Footwear</h2>
                    <div class="sc-grid-3">
                        @foreach($moreFootwear as $rel)
                            @php
                                $rImg = $rel->images?->first()?->path;
                                $rSrc = $rImg ? (str_starts_with($rImg, 'http') || str_starts_with($rImg, '/') ? $rImg : asset('storage/' . $rImg)) : '/themes/odaline/demo/products/boots.webp';
                            @endphp
                            <article class="sc-card">
                                <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $rel->slug]) }}" class="sc-card-media">
                                    <img src="{{ $rSrc }}" alt="{{ $rel->title }}" loading="lazy">
                                </a>
                                <div class="sc-card-body">
                                    <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $rel->slug]) }}" class="sc-card-title">{{ $rel->title }}</a>
                                    <div class="sc-card-price-row">
                                        <span class="sc-price-now">₹{{ number_format($rel->base_price / 100, 2) }}</span>
                                    </div>
                                    <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $rel->slug]) }}" class="sc-btn-select">Select options</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </main>
</div>
