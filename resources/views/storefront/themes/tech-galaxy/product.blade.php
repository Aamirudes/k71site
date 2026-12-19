@php
    $tgService = app(\App\Services\Storefront\Themes\TechGalaxyThemeService::class);
    $tgPayload = $tgService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, null, false);
    $s = $tgPayload['settings'];
    $defaultDark = ($s['default_mode'] ?? 'dark') !== 'light';

    $imgs = $product->images?->map(fn ($i) => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/') ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = (int) (($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price);
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;
    $discountPct = $hasSale ? (int) round((($cmpPaise - $effectivePaise) / $cmpPaise) * 100) : 0;
    $totalStock = $variants->isNotEmpty() ? (int) $variants->sum('stock') : (int) ($product->total_stock ?? 0);

    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');

    $related = ($vendorProducts ?? $relatedProducts ?? collect())->where('id', '!=', $product->id)->take(4);
    $reviews = $product->reviews?->where('is_approved', true)->take(4) ?? collect();
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/tech-galaxy/css/tech-galaxy.css') }}?v=2">

<div class="tg-root {{ $defaultDark ? '' : 'tg-light' }}"
     style="--tg-accent: {{ $s['accent_color'] }}; --tg-accent-soft: color-mix(in srgb, {{ $s['accent_color'] }} 16%, transparent); --tg-accent-glow: color-mix(in srgb, {{ $s['accent_color'] }} 36%, transparent);"
     :class="lightMode ? 'tg-light' : ''"
     x-data="{
        lightMode: {{ $defaultDark ? 'false' : 'true' }},
        activeImg: @js($imgs[0] ?? ''),
        variantId: '{{ $firstVariant?->id ?? '' }}',
        pricePaise: {{ $effectivePaise }},
        qty: 1,
        adding: false,
        toastMsg: '',
        init() {
            const saved = localStorage.getItem('k71_tg_mode');
            if (saved === 'light' || saved === 'dark') this.lightMode = (saved === 'light');
        },
        toggleMode() {
            this.lightMode = !this.lightMode;
            localStorage.setItem('k71_tg_mode', this.lightMode ? 'light' : 'dark');
        },
        toast(msg) {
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
                    body: JSON.stringify({ product_id: {{ $product->id }}, variant_id: this.variantId || null, quantity: this.qty })
                });
                const d = await res.json();
                if (d && d.success) {
                    if (buyNow) window.location.href = '{{ route('checkout.index') }}';
                    else if (typeof window.openK71Cart === 'function') window.openK71Cart();
                    else window.location.href = '{{ route('cart.index') }}';
                } else {
                    this.toast(d?.message || 'Unable to add item');
                }
            } finally { this.adding = false; }
        }
     }">

    <div class="tg-universe-wrap" aria-hidden="true">
        <div class="tg-fallback-orbits" style="display:flex;opacity:0.45;">
            <span class="tg-fallback-ring tg-fallback-ring--2"></span>
            <span class="tg-fallback-ring tg-fallback-ring--3"></span>
        </div>
    </div>

    <header class="tg-header">
        <div class="tg-container tg-header-inner">
            <a href="{{ $vendor->storefront_url }}" class="tg-brand">← {{ $tgPayload['brand_name'] }}</a>
            <div class="tg-header-actions">
                <button type="button" class="tg-icon-btn" @click="toggleMode()" aria-label="Toggle appearance">
                    <span x-show="!lightMode" style="font-size:13px;">☾</span>
                    <span x-show="lightMode" x-cloak style="font-size:13px;">☀</span>
                </button>
                <button type="button" class="tg-bag-btn"
                        onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }">
                    <span>Bag</span>
                    <span class="tg-badge-count">{{ $bagCount }}</span>
                </button>
            </div>
        </div>
    </header>

    <main class="tg-container tg-pdp-wrap">
        <div class="tg-mono" style="font-size:11px;color:var(--tg-muted);margin-bottom:20px;">
            <a href="{{ $vendor->storefront_url }}">{{ $tgPayload['brand_name'] }}</a>
            <span> / </span>
            <span>{{ $product->category?->name ?? 'Technology' }}</span>
        </div>

        <div class="tg-pdp-grid">
            <div>
                <div class="tg-pdp-gallery-main">
                    @if(!empty($imgs))
                        <img :src="activeImg" src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                    @else
                        <div class="tg-device-art"><span>{{ $product->category?->name ?? 'Tech Galaxy' }}</span></div>
                    @endif
                </div>

                @if(count($imgs) > 1)
                    <div class="tg-pdp-thumbs">
                        @foreach($imgs as $thumb)
                            <button type="button" class="tg-pdp-thumb" :class="{ 'is-active': activeImg === @js($thumb) }" @click="activeImg = @js($thumb)">
                                <img src="{{ $thumb }}" alt="">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="tg-pdp-panel">
                <span class="tg-eyebrow"><span class="tg-eyebrow-dot"></span><span>{{ $product->category?->name ?? 'Hardware' }}</span></span>
                <h1 style="font-size:clamp(1.7rem,3.4vw,2.6rem);font-weight:700;line-height:1.08;margin-top:10px;">{{ $product->title }}</h1>

                <div class="tg-price-row">
                    <span class="tg-price-now" x-text="'₹' + Math.round(pricePaise / 100).toLocaleString('en-IN')">₹{{ number_format($effectivePaise / 100, 0) }}</span>
                    @if($hasSale)
                        <span class="tg-price-old">₹{{ number_format($cmpPaise / 100, 0) }}</span>
                        <span class="tg-discount-tag">{{ $discountPct }}% OFF</span>
                    @endif
                </div>

                <p class="tg-mono" style="margin-top:10px;font-size:11px;color:{{ $totalStock > 0 ? '#34d399' : '#f87171' }};letter-spacing:0.12em;text-transform:uppercase;">
                    {{ $totalStock > 0 ? 'In Stock (' . $totalStock . ' available)' : 'Out of Stock' }}
                </p>

                @if($variants->isNotEmpty())
                    <div style="margin-top:20px;">
                        <div class="tg-mono" style="font-size:10px;letter-spacing:0.16em;text-transform:uppercase;color:var(--tg-muted);">Select Configuration</div>
                        <div class="tg-variant-list">
                            @foreach($variants as $v)
                                @php
                                    $vPaise = (int) ($v->price_override > 0 ? $v->price_override : $product->base_price);
                                    $vLabel = collect([$v->size, $v->color, $v->title])->map(fn ($x) => trim((string) $x))->filter()->unique()->implode(' / ') ?: ($v->sku ?: 'Standard');
                                @endphp
                                <button type="button" class="tg-chip"
                                        :class="{ 'is-active': variantId == '{{ $v->id }}' }"
                                        @click="variantId = '{{ $v->id }}'; pricePaise = {{ $vPaise }};"
                                        @if((int) $v->stock <= 0) disabled @endif>
                                    {{ $vLabel }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div style="display:flex;align-items:center;gap:10px;margin-top:24px;">
                    <div style="display:inline-flex;align-items:center;border:1px solid var(--tg-line-strong);border-radius:999px;height:46px;padding:0 10px;gap:12px;">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" style="background:transparent;border:0;color:var(--tg-ink);font-size:16px;cursor:pointer;">−</button>
                        <span class="tg-mono" x-text="qty" style="font-size:13px;">1</span>
                        <button type="button" @click="qty = Math.min(10, qty + 1)" style="background:transparent;border:0;color:var(--tg-ink);font-size:16px;cursor:pointer;">+</button>
                    </div>
                    <button type="button" class="tg-btn tg-btn-accent" style="flex:1;" @click="addBag(false)" :disabled="adding || {{ $totalStock <= 0 ? 'true' : 'false' }}">
                        <span x-text="adding ? 'Adding...' : 'Add to Tech Bag'">Add to Tech Bag</span>
                    </button>
                </div>

                <button type="button" class="tg-btn tg-btn-primary" style="width:100%;margin-top:10px;" @click="addBag(true)" :disabled="adding || {{ $totalStock <= 0 ? 'true' : 'false' }}">
                    Buy Now →
                </button>

                @if(!empty($product->description))
                    <div style="margin-top:24px;padding-top:18px;border-top:1px solid var(--tg-line);font-size:13.5px;line-height:1.68;color:var(--tg-ink-soft);">
                        {!! nl2br(e(strip_tags((string) $product->description))) !!}
                    </div>
                @endif

                @if($product->brand || $product->sku)
                    <div class="tg-mono" style="margin-top:18px;padding-top:16px;border-top:1px solid var(--tg-line);display:grid;gap:6px;font-size:11px;color:var(--tg-muted);">
                        @if($product->brand)<div>BRAND: {{ $product->brand }}</div>@endif
                        @if($product->sku)<div>SKU: {{ $product->sku }}</div>@endif
                        <div>STORE: {{ $tgPayload['brand_name'] }}</div>
                    </div>
                @endif
            </div>
        </div>

        @if($reviews->isNotEmpty())
            <section style="margin-top:56px;">
                <h2 style="font-size:22px;font-weight:600;margin-bottom:18px;">Verified Reviews</h2>
                <div class="tg-deals-grid">
                    @foreach($reviews as $rev)
                        <div class="tg-trust-card">
                            <div style="color:#f59e0b;font-size:12px;margin-bottom:8px;">{{ str_repeat('★', max(1, min(5, (int) $rev->rating))) }}</div>
                            <p style="color:var(--tg-ink-soft);">{{ Str::limit(strip_tags((string) ($rev->comment ?? $rev->body ?? '')), 180) }}</p>
                            <div class="tg-mono" style="font-size:10px;color:var(--tg-muted);margin-top:10px;">{{ $rev->user?->name ?? 'Buyer' }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if($related->isNotEmpty())
            <section style="margin-top:56px;">
                <h2 style="font-size:22px;font-weight:600;margin-bottom:18px;">More From {{ $tgPayload['brand_name'] }}</h2>
                <div class="tg-catalog-grid">
                    @foreach($related as $rel)
                        @php
                            $rImg = $rel->images?->first()?->path;
                            $rSrc = $rImg ? (str_starts_with($rImg, 'http') || str_starts_with($rImg, '/') ? $rImg : asset('storage/' . ltrim($rImg, '/'))) : '';
                        @endphp
                        <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $rel->slug]) }}" class="tg-tile">
                            <div class="tg-tile-media">
                                @if($rSrc)
                                    <img src="{{ $rSrc }}" alt="{{ $rel->title }}" loading="lazy">
                                @else
                                    <div class="tg-device-art"><span>{{ $rel->category?->name ?? 'Tech' }}</span></div>
                                @endif
                            </div>
                            <div class="tg-tile-body">
                                <span class="tg-tile-title" style="font-size:14px;">{{ $rel->title }}</span>
                                <span class="tg-mono" style="font-size:13px;font-weight:700;">₹{{ number_format($rel->base_price / 100, 0) }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    <div x-show="toastMsg" x-cloak class="tg-toast" x-text="toastMsg" role="status"></div>
</div>
