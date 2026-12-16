@php
    $odService = app(\App\Services\Storefront\Themes\OdalineLookbookService::class);
    $odPayload = $odService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), false);
    $odSettings = $odPayload['settings'];

    $imgs = $product->images?->map(fn($i) => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/') ? $i->path : asset('storage/' . $i->path))->values()->all() ?? [];
    if (empty($imgs)) {
        $imgs = ['/themes/odaline/demo/products/dress.webp'];
    }

    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = ($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price;

    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = collect(session('guest_cart', []))->sum('quantity');
    }
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Jost:wght@200;300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/odaline/css/odaline.css') }}?v=2">

<div class="odaline-root" style="min-height:100dvh;--od-accent:{{ $odSettings['accent_color'] ?? '#9A845C' }};">
    {{-- Slim Hairline Top Navigation --}}
    <header class="od-nav">
        <div class="od-nav-left">
            <a href="{{ $vendor->storefront_url }}" class="od-nav-btn">← RUNWAY</a>
            <a href="{{ $vendor->storefront_url }}#odaline-catalog" class="od-nav-btn od-nav-link-desktop">COLLECTION</a>
        </div>
        <div style="text-align:center;">
            <a href="{{ $vendor->storefront_url }}" class="od-wordmark">{{ mb_strtoupper($odSettings['wordmark_override'] ?: $vendor->shop_name) }}</a>
        </div>
        <div class="od-nav-right">
            <button type="button" class="od-nav-btn" onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }">
                BAG ({{ $bagCount }})
            </button>
        </div>
    </header>

    {{-- Editorial Split Gallery & Sticky Purchase Architecture --}}
    <main x-data="{
        selectedVariantId: '{{ $firstVariant?->id ?? '' }}',
        selectedPricePaise: {{ (int) $effectivePaise }},
        qty: 1,
        adding: false,
        formatPrice(p) {
            return '₹' + Number(p / 100).toLocaleString('en-IN', { maximumFractionDigits: 0 });
        },
        async addToAtelierBag() {
            if (this.adding) return;
            this.adding = true;
            try {
                const res = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ product_id: {{ $product->id }}, variant_id: this.selectedVariantId || null, quantity: this.qty })
                });
                const d = await res.json();
                if (d && d.success) {
                    if (typeof window.openK71Cart === 'function') window.openK71Cart();
                    else window.location.href = '{{ route('cart.index') }}';
                }
            } finally { this.adding = false; }
        }
    }" style="max-width:1400px;margin:0 auto;padding:28px 18px 64px;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:40px;align-items:start;">

        {{-- Left Stacked Lookbook Frames --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;">
            @foreach($imgs as $idx => $url)
                <div style="background:linear-gradient(180deg,#FAF8F4 0%,#EFE8DC 100%);border:1px solid var(--od-hairline);aspect-ratio:3/4;display:flex;align-items:center;justify-content:center;padding:24px;overflow:hidden;">
                    <img src="{{ $url }}" alt="{{ $product->title }} view {{ $idx + 1 }}" style="max-width:100%;max-height:100%;object-fit:contain;" />
                </div>
            @endforeach
        </div>

        {{-- Right Sticky Atelier Acquisition Panel --}}
        <div style="position:sticky;top:76px;background:var(--od-nav-bg);border:1px solid var(--od-hairline);padding:28px 26px;">
            <div style="font-size:9px;letter-spacing:0.24em;text-transform:uppercase;color:var(--od-muted);">
                {{ $odSettings['collection_kicker'] ?? 'SALT LINE' }} · {{ mb_strtoupper($product->category?->name ?? 'COLLECTION') }}
            </div>

            <h1 style="font-family:var(--od-font-sans);font-weight:300;font-size:clamp(22px,2.5vw,32px);letter-spacing:0.14em;text-transform:uppercase;line-height:1.2;margin:10px 0 0;">
                {{ $product->title }}
            </h1>

            <div style="display:flex;align-items:baseline;gap:12px;margin-top:14px;padding-bottom:16px;border-bottom:1px solid var(--od-hairline);">
                <span style="font-size:20px;font-weight:400;letter-spacing:0.06em;" x-text="formatPrice(selectedPricePaise)">
                    ₹{{ number_format($effectivePaise / 100, 0) }}
                </span>
                @if($product->compare_at_price && $product->compare_at_price > $effectivePaise)
                    <span style="font-size:13px;color:var(--od-muted);text-decoration:line-through;">₹{{ number_format($product->compare_at_price / 100, 0) }}</span>
                @endif
                <span style="font-size:9px;letter-spacing:0.18em;color:var(--od-muted);text-transform:uppercase;">TAXES INCLUDED</span>
            </div>

            @if($product->short_description || $product->description)
                <p style="font-family:var(--od-font-serif);font-size:16.5px;line-height:1.65;color:rgba(20,17,15,0.82);margin:18px 0;">
                    {!! nl2br(e(strip_tags((string) ($product->short_description ?: $product->description)))) !!}
                </p>
            @endif

            {{-- Hairline Variant / Size Grid --}}
            @if($variants->isNotEmpty())
                <div style="margin-top:18px;">
                    <div style="font-size:9.5px;letter-spacing:0.2em;text-transform:uppercase;color:var(--od-muted);margin-bottom:10px;">
                        SELECT SIZE / EDITION
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                        @foreach($variants as $v)
                            @php
                                $vPrice = $v->price_override > 0 ? $v->price_override : $product->base_price;
                                $vLabel = collect([$v->size, $v->color, $v->title])->map(fn ($x) => trim((string) $x))->filter()->unique()->implode(' · ') ?: ($v->sku ?: 'Standard');
                            @endphp
                            <button type="button"
                                    @click="selectedVariantId = '{{ $v->id }}'; selectedPricePaise = {{ (int) $vPrice }};"
                                    :style="selectedVariantId == '{{ $v->id }}' ? 'background:#14110F;color:#FAF8F4;border-color:#14110F;' : 'background:transparent;color:#14110F;border-color:rgba(20,17,15,0.22);'"
                                    style="min-height:42px;padding:0 16px;border:1px solid;font-size:10.5px;letter-spacing:0.16em;text-transform:uppercase;cursor:pointer;">
                                {{ $vLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Acquisition Controls --}}
            <div style="display:flex;gap:10px;margin-top:24px;">
                <div style="display:flex;align-items:center;border:1px solid var(--od-hairline-strong);height:48px;">
                    <button type="button" @click="qty = Math.max(1, qty - 1)" style="width:40px;height:100%;background:transparent;border:0;font-size:15px;cursor:pointer;">−</button>
                    <span x-text="qty" style="width:32px;text-align:center;font-size:12px;">1</span>
                    <button type="button" @click="qty = Math.min(10, qty + 1)" style="width:40px;height:100%;background:transparent;border:0;font-size:15px;cursor:pointer;">+</button>
                </div>
                <button type="button"
                        @click="addToAtelierBag()"
                        class="od-sheet-btn"
                        style="flex:1;height:48px;font-size:11px;letter-spacing:0.22em;">
                    <span x-show="!adding">ADD TO ATELIER BAG</span>
                    <span x-show="adding">ADDING...</span>
                </button>
            </div>

            {{-- Hairline Specifications Accordions --}}
            <div style="margin-top:26px;border-top:1px solid var(--od-hairline);">
                <details open style="border-bottom:1px solid var(--od-hairline);padding:12px 0;">
                    <summary style="font-size:10px;letter-spacing:0.2em;text-transform:uppercase;cursor:pointer;">PROVENANCE &amp; DETAILS</summary>
                    <p style="font-family:var(--od-font-serif);font-size:14.5px;color:var(--od-muted);margin-top:8px;line-height:1.55;">
                        {{ strip_tags((string) ($product->description ?: 'Crafted cleanly in small studio runs. Stored and dispatched directly by ' . $vendor->shop_name . '.')) }}
                    </p>
                </details>
                <details style="border-bottom:1px solid var(--od-hairline);padding:12px 0;">
                    <summary style="font-size:10px;letter-spacing:0.2em;text-transform:uppercase;cursor:pointer;">DISPATCH &amp; ATELIER CARE</summary>
                    <p style="font-family:var(--od-font-serif);font-size:14.5px;color:var(--od-muted);margin-top:8px;line-height:1.55;">
                        Express tracked dispatch directly from {{ $vendor->shop_name }}{{ $vendor->city ? ' (' . $vendor->city . ')' : '' }}.
                    </p>
                </details>
            </div>
        </div>
    </main>

    {{-- Sibling Collection Pieces --}}
    @if(($vendorProducts ?? collect())->isNotEmpty())
        <section class="od-section" style="background:var(--od-nav-bg);">
            <div class="od-container">
                <div class="od-kicker">FROM THE SAME EDIT</div>
                <h2 style="font-size:20px;font-weight:300;letter-spacing:0.2em;text-transform:uppercase;margin:0 0 22px;">COMPLETE THE SILHOUETTE</h2>
                <div class="od-archive-grid">
                    @foreach($vendorProducts as $vp)
                        @php
                            $vpImg = $vp->images?->first()?->path ? (str_starts_with($vp->images->first()->path, 'http') ? $vp->images->first()->path : asset('storage/' . $vp->images->first()->path)) : '/themes/odaline/demo/products/dress.webp';
                        @endphp
                        <article class="od-archive-card">
                            <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $vp->slug]) }}" class="od-archive-thumb">
                                <img src="{{ $vpImg }}" alt="{{ $vp->title }}" loading="lazy" />
                            </a>
                            <a href="{{ route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $vp->slug]) }}" style="font-size:11px;letter-spacing:0.14em;text-transform:uppercase;color:var(--od-ink);text-decoration:none;">
                                {{ $vp->title }}
                            </a>
                            <div style="font-size:11px;color:var(--od-muted);margin-top:4px;">₹{{ number_format($vp->base_price / 100, 0) }}</div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
