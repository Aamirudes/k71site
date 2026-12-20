@php
    $infService = app(\App\Services\Storefront\Themes\InfinityThemeService::class);
    $infPayload = $infService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $infPayload['settings'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'INFINITY');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '/';
    $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = (int) (($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price);
    $cmpPaise = (int) ($product->compare_at_price ?? 0);
    $hasSale = $cmpPaise > $effectivePaise;
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/infinity/css/infinity.css') }}?v=1">

<div class="inf-root"
     style="--inf-terra: {{ $s['accent_terracotta'] }}; --inf-black: {{ $s['court_bg'] }}; --inf-cream: {{ $s['cream_ink'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    <header class="inf-nav" style="background:rgba(11,10,8,.88);backdrop-filter:blur(10px);">
        <a href="{{ $storeUrl }}" class="inf-mark">
            <span>{{ $s['hero_brand_mark'] }}</span>
            <span class="inf-mark-name">{{ strtoupper(\Illuminate\Support\Str::limit($brandName, 14, '')) }}</span>
        </a>
        <button type="button" class="inf-cta-box"
                onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }">
            <span>BAG (<span data-inf-bag>{{ $bagCount }}</span>)</span>
            <span class="inf-cta-arrow">→</span>
        </button>
    </header>

    <main class="inf-pdp">
        <div style="font-family:var(--inf-mono);font-size:11px;letter-spacing:.18em;color:var(--inf-muted);margin-bottom:24px;">
            <a href="{{ $storeUrl }}" style="color:var(--inf-terra);">← COURT DROP</a> / {{ strtoupper($product->title) }}
        </div>

        <div class="inf-pdp-grid">
            <div class="inf-pdp-frame">
                @if(!empty($imgs[0]))
                    <img src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                @else
                    <span style="font-family:var(--inf-display);font-size:84px;color:rgba(246,239,227,.18);">{{ $s['hero_brand_mark'] }}</span>
                @endif
            </div>

            <div>
                <div style="font-family:var(--inf-mono);font-size:11px;letter-spacing:.2em;color:var(--inf-terra);">PRO SERIES · {{ strtoupper($product->category?->name ?? 'FOOTWEAR') }}</div>
                <h1 class="inf-pdp-title">{{ strtoupper($product->title) }}</h1>

                <div style="display:flex;align-items:baseline;gap:12px;margin-bottom:24px;">
                    <span style="font-size:26px;font-weight:700;" id="inf-pdp-price">₹{{ number_format($effectivePaise / 100, 0) }}</span>
                    @if($hasSale)
                        <s style="color:var(--inf-muted);">₹{{ number_format($cmpPaise / 100, 0) }}</s>
                    @endif
                </div>

                @if($variants->isNotEmpty())
                    <div style="font-family:var(--inf-mono);font-size:11px;letter-spacing:.16em;color:var(--inf-sand);">SELECT SIZE / VARIANT</div>
                    <div class="inf-pdp-sizes">
                        @foreach($variants as $v)
                            @php
                                $vLabel = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'OS';
                                $vPrice = (int) (($v->price_override > 0) ? $v->price_override : $product->base_price);
                            @endphp
                            <button type="button"
                                    class="inf-pdp-sz {{ $firstVariant && $firstVariant->id === $v->id ? 'is-on' : '' }}"
                                    data-inf-variant="{{ $v->id }}"
                                    data-price="₹{{ number_format($vPrice / 100, 0) }}">
                                {{ $vLabel }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">
                    <button type="button" class="inf-cta-box" style="width:100%;justify-content:space-between;padding:12px 12px 12px 22px;"
                            data-inf-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $firstVariant?->id ?? '' }}">
                        <span>ADD TO BAG</span>
                        <span class="inf-cta-arrow">→</span>
                    </button>
                    <button type="button" class="inf-ghost-btn" style="width:100%;"
                            data-inf-atc data-buy-now="1" data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $firstVariant?->id ?? '' }}">
                        BUY NOW
                    </button>
                </div>

                <div style="border-top:1px solid var(--inf-line);padding-top:18px;font-size:14px;line-height:1.7;color:rgba(237,228,210,.78);">
                    {!! nl2br(e($product->description ?: 'Engineered for lateral stability, breathable lockdown, and responsive court cushioning.')) !!}
                </div>
            </div>
        </div>
    </main>

    <div class="inf-toast" id="inf-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/infinity/js/infinity.js') }}?v=1" defer></script>
