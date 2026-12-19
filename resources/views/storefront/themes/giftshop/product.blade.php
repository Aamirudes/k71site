@php
    $gsService = app(\App\Services\Storefront\Themes\GiftShopThemeService::class);
    $gsPayload = $gsService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $gsPayload['settings'];

    $imgs = $product->images?->map(fn ($i) => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/') ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = (int) (($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price);
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;
    $totalStock = $variants->isNotEmpty() ? (int) $variants->sum('stock') : (int) ($product->total_stock ?? 0);

    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');

    $related = ($vendorProducts ?? $relatedProducts ?? collect())->where('id', '!=', $product->id)->take(4);
    $approvedReviews = $product->reviews?->where('is_approved', true) ?? collect();
    $reviewCount = $approvedReviews->count();
    $avgRating = $reviewCount > 0 ? round((float) $approvedReviews->avg('rating'), 1) : null;
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@500;600;700&family=Libre+Baskerville:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/giftshop/css/giftshop.css') }}?v=1">

<div class="gs-root"
     style="--gs-purple: {{ $s['primary_purple'] }}; --gs-berry: {{ $s['accent_berry'] }};"
     x-data="{
        activeImg: @js($imgs[0] ?? ''),
        variantId: '{{ $firstVariant?->id ?? '' }}',
        pricePaise: {{ $effectivePaise }},
        qty: 1,
        customName: '',
        addonWrap: false,
        addonChoc: false,
        addonLetter: false,
        adding: false,
        toastMsg: '',
        notify(msg) {
            this.toastMsg = msg;
            setTimeout(() => { if (this.toastMsg === msg) this.toastMsg = ''; }, 2400);
        },
        async addBag(buyNow = false) {
            if (this.adding) return;
            this.adding = true;
            try {
                const res = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({
                        product_id: {{ $product->id }},
                        variant_id: this.variantId || null,
                        quantity: this.qty,
                        notes: this.customName ? ('Name on box: ' + this.customName) : ''
                    })
                });
                const d = await res.json();
                if (d && d.success) {
                    if (buyNow) window.location.href = '{{ route('checkout.index') }}';
                    else if (typeof window.openK71Cart === 'function') window.openK71Cart();
                    else window.location.href = '{{ route('cart.index') }}';
                } else {
                    this.notify(d?.message || 'Unable to add gift');
                }
            } finally { this.adding = false; }
        }
     }">

    {{-- Top Ticker --}}
    <div class="gs-marquee">
        <div class="gs-marquee-track">
            @for($copy = 0; $copy < 2; $copy++)
                @foreach(($s['announcement_items'] ?? ['DISPATCH WITHIN 24 HOURS', 'FREE GIFT ON PREPAID ORDERS']) as $msg)
                    <span class="gs-marquee-item"><span>✦</span><span>{{ $msg }}</span></span>
                @endforeach
            @endfor
        </div>
    </div>

    {{-- Header --}}
    <header class="gs-header">
        <div class="gs-container">
            <div class="gs-header-row1">
                <a href="{{ $vendor->storefront_url }}" class="gs-icon-btn" aria-label="Back to store">←</a>
                <a href="{{ $vendor->storefront_url }}" class="gs-wordmark">{{ $gsPayload['brand_name'] }}</a>
                <div class="gs-header-icons">
                    <button type="button" class="gs-icon-btn"
                            onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                        <span class="gs-bag-badge">{{ $bagCount }}</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <main class="gs-container gs-pdp-main">
        <div class="gs-pdp-grid">
            {{-- Left Image Showcase --}}
            <div>
                <div class="gs-pdp-frame">
                    @if(!empty($imgs))
                        <img :src="activeImg" src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                    @else
                        <div class="gs-gift-placeholder" style="font-size:64px;"><span>🎁</span></div>
                    @endif
                </div>

                @if(count($imgs) > 1)
                    <div style="display:flex;gap:10px;margin-top:12px;overflow-x:auto;">
                        @foreach($imgs as $thumb)
                            <button type="button" @click="activeImg = @js($thumb)"
                                    style="width:72px;height:86px;border-radius:10px;overflow:hidden;border:2px solid;padding:0;cursor:pointer;flex-shrink:0;"
                                    :style="activeImg === @js($thumb) ? 'border-color:#5b2c91' : 'border-color:transparent'">
                                <img src="{{ $thumb }}" alt="" style="width:100%;height:100%;object-fit:cover;">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Gifting Configurator --}}
            <div>
                <div style="font-size:10.5px;letter-spacing:0.14em;text-transform:uppercase;color:var(--gs-muted);margin-bottom:6px;">
                    {{ strtoupper($gsPayload['brand_name']) }}
                </div>

                <h1 style="font-size:clamp(1.65rem,3vw,2.35rem);line-height:1.18;">{{ $product->title }}</h1>

                @if($avgRating !== null)
                    <div style="display:flex;align-items:center;gap:6px;margin-top:10px;font-size:13px;">
                        <span style="color:#f59e0b;letter-spacing:1px;">★★★★★</span>
                        <strong>{{ $avgRating }}/5</strong>
                        <span style="color:var(--gs-muted);">({{ $reviewCount }} Reviews)</span>
                    </div>
                @endif

                <div style="display:flex;align-items:center;gap:10px;margin-top:14px;flex-wrap:wrap;">
                    @if($hasSale)
                        <span style="font-size:15px;color:var(--gs-muted);text-decoration:line-through;">Rs. {{ number_format($cmpPaise / 100, 2) }}</span>
                    @endif
                    <span style="font-size:20px;font-weight:700;color:var(--gs-ink);"
                          x-text="'Rs. ' + (pricePaise / 100).toLocaleString('en-IN', {minimumFractionDigits:2})">
                        Rs. {{ number_format($effectivePaise / 100, 2) }}
                    </span>
                    @if($hasSale)
                        <span class="gs-sale-pill" style="position:static;">Sale</span>
                    @endif
                </div>

                @if($variants->isNotEmpty())
                    <div style="margin-top:16px;">
                        <div style="font-size:12px;color:var(--gs-muted);margin-bottom:8px;">Select Option</div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            @foreach($variants as $v)
                                @php
                                    $vPaise = (int) ($v->price_override > 0 ? $v->price_override : $product->base_price);
                                    $vLabel = collect([$v->size, $v->color, $v->title])->map(fn ($x) => trim((string) $x))->filter()->unique()->implode(' / ') ?: ($v->sku ?: 'Standard');
                                @endphp
                                <button type="button"
                                        @click="variantId = '{{ $v->id }}'; pricePaise = {{ $vPaise }};"
                                        :style="variantId == '{{ $v->id }}' ? 'background:#5b2c91;color:#fff;border-color:#5b2c91;' : 'background:#fff;color:#3d081b;border-color:rgba(61,8,27,0.22);'"
                                        style="min-width:44px;padding:8px 18px !important;border-radius:999px;border:1px solid;font-size:12px;font-weight:600;cursor:pointer;"
                                        @if((int) $v->stock <= 0) disabled @endif>
                                    {{ $vLabel }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Quantity --}}
                <div style="margin-top:18px;">
                    <div style="font-size:12px;color:var(--gs-muted);margin-bottom:8px;">Quantity</div>
                    <div class="gs-qty-pill">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" aria-label="Decrease quantity">−</button>
                        <span x-text="qty">1</span>
                        <button type="button" @click="qty = Math.min(10, qty + 1)" aria-label="Increase quantity">+</button>
                    </div>
                </div>

                {{-- Name Personalization --}}
                <div style="margin-top:20px;">
                    <label style="display:block;font-size:11.5px;font-weight:700;letter-spacing:0.06em;color:var(--gs-plum);margin-bottom:8px;">
                        {{ $s['personalization_label'] }}
                    </label>
                    <input type="text" x-model="customName" class="gs-personalize-input" placeholder="Type your text here...">
                </div>

                {{-- Optional Gift Add-on Checklist (Informational Preferences) --}}
                @if($s['show_gift_addons'])
                    <div style="margin-top:22px;">
                        <div style="font-size:10.5px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:var(--gs-muted);margin-bottom:6px;">
                            WANT TO MAKE IT EXTRA SPECIAL?
                        </div>
                        <label class="gs-addon-row">
                            <span style="display:flex;align-items:center;gap:10px;">
                                <input type="checkbox" x-model="addonWrap">
                                <span>
                                    <strong style="display:block;font-size:13px;">🎁 Premium Gift Wrap</strong>
                                    <small style="color:var(--gs-muted);font-size:11.5px;">Request ribbon wrap preference</small>
                                </span>
                            </span>
                            <span style="font-size:12.5px;font-weight:600;">Optional</span>
                        </label>
                        <label class="gs-addon-row">
                            <span style="display:flex;align-items:center;gap:10px;">
                                <input type="checkbox" x-model="addonLetter">
                                <span>
                                    <strong style="display:block;font-size:13px;">📜 Personalized Message Card</strong>
                                    <small style="color:var(--gs-muted);font-size:11.5px;">Include a handwritten note</small>
                                </span>
                            </span>
                            <span style="font-size:12.5px;font-weight:600;">Optional</span>
                        </label>
                    </div>
                @endif

                <div style="display:grid;gap:10px;margin-top:24px;">
                    <button type="button" @click="addBag(false)" :disabled="adding || {{ $totalStock <= 0 ? 'true' : 'false' }}"
                            class="gs-pill-btn gs-pill-berry" style="width:100%;height:48px;font-size:13.5px;">
                        <span x-text="adding ? 'Adding Gift...' : 'Add to cart'">Add to cart</span>
                    </button>
                    <button type="button" @click="addBag(true)" :disabled="adding || {{ $totalStock <= 0 ? 'true' : 'false' }}"
                            class="gs-pill-btn gs-pill-purple" style="width:100%;height:48px;font-size:13.5px;">
                        🎁 Buy Now
                    </button>
                </div>

                @if(!empty($product->description))
                    <div style="margin-top:22px;padding-top:16px;border-top:1px solid var(--gs-border);font-size:13.5px;line-height:1.65;color:var(--gs-plum);">
                        {!! nl2br(e(strip_tags((string) $product->description))) !!}
                    </div>
                @endif
            </div>
        </div>

        @if($related->isNotEmpty())
            <section style="margin-top:48px;">
                <h2 class="gs-section-title">You may also like</h2>
                <div class="gs-grid-6" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr));">
                    @foreach($related as $rel)
                        @php
                            $rImg = $rel->images?->first()?->path;
                            $rSrc = $rImg ? (str_starts_with($rImg, 'http') || str_starts_with($rImg, '/') ? $rImg : asset('storage/' . ltrim($rImg, '/'))) : '';
                        @endphp
                        <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $rel->slug]) }}" class="gs-card">
                            <div class="gs-card-media">
                                @if($rSrc)
                                    <img src="{{ $rSrc }}" alt="{{ $rel->title }}" loading="lazy">
                                @else
                                    <div class="gs-gift-placeholder"><span>🎁</span></div>
                                @endif
                            </div>
                            <span class="gs-card-title">{{ $rel->title }}</span>
                            <span class="gs-price-now">Rs. {{ number_format($rel->base_price / 100, 2) }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <div x-show="toastMsg" x-cloak class="gs-toast" x-text="toastMsg" role="status"></div>
</div>
