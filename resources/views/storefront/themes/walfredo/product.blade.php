@php
    $wfService = app(\App\Services\Storefront\Themes\WalfredoThemeService::class);
    $wfPayload = $wfService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $wfPayload['settings'];
    $trustCards = $wfPayload['trust_cards'];

    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'WALFREDO');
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
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Inter:wght@400;500;600;700;800&family=Luckiest+Guy&family=Tilt+Warp&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/walfredo/css/walfredo.css') }}?v=1">

<div class="wf-root"
     style="--wf-night: {{ $s['night_bg'] }}; --wf-coral: {{ $s['accent_coral'] }}; --wf-yellow: {{ $s['accent_yellow'] }}; --wf-sky: {{ $s['sky_band'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    <header class="wf-header" style="background: rgba(8,14,40,.92); backdrop-filter: blur(8px);">
        <div class="wf-header-inner">
            <a href="{{ $storeUrl }}" class="wf-logo-badge">
                <small>ORIGINALS</small>
                <strong>{{ strtoupper(\Illuminate\Support\Str::limit($brandName, 12, '')) }}</strong>
            </a>

            <button type="button"
                    class="wf-cart-pill"
                    onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                    aria-label="Open Cart">
                <span>Cart</span>
                <span class="wf-cart-count" data-wf-cart-count>{{ $bagCount }}</span>
            </button>
        </div>
    </header>

    <main class="wf-pdp-wrap">
        <div style="margin-bottom:18px;font-size:13px;font-weight:700;color:rgba(255,255,255,.72);">
            <a href="{{ $storeUrl }}" style="color:#FDC902;">← Back to drops</a> / {{ $product->title }}
        </div>

        <div class="wf-pdp-grid">
            {{-- Left: Thick-framed comic gallery --}}
            <div class="wf-pdp-gallery">
                <div class="wf-pdp-main-img">
                    @if(!empty($imgs[0]))
                        <img id="wf-pdp-main-img" src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                    @else
                        <div style="font-size:90px;">👟</div>
                    @endif
                </div>
                @if(count($imgs) > 1)
                    <div class="wf-pdp-thumbs">
                        @foreach($imgs as $idx => $imgUrl)
                            <button type="button"
                                    class="wf-pdp-thumb {{ $idx === 0 ? 'is-on' : '' }}"
                                    data-wf-thumb="{{ $imgUrl }}">
                                <img src="{{ $imgUrl }}" alt="{{ $product->title }} thumb {{ $idx + 1 }}">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right: Comic pop buy card --}}
            <div class="wf-pdp-buy">
                <h1 class="wf-pdp-title">{{ $product->title }}</h1>

                <div class="wf-pdp-price-row">
                    <span class="wf-pdp-price" id="wf-pdp-price-val">₹{{ number_format($effectivePaise / 100, 0) }}</span>
                    @if($hasSale)
                        <span class="wf-pdp-mrp">₹{{ number_format($cmpPaise / 100, 0) }}</span>
                        <span class="wf-pdp-badge">{{ $discount }}% OFF</span>
                    @endif
                </div>

                @if($variants->isNotEmpty())
                    <div style="font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;">Select Size</div>
                    <div class="wf-pdp-sizes">
                        @foreach($variants as $v)
                            @php
                                $vLabel = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'UK Size';
                                $vPrice = (int) (($v->price_override > 0) ? $v->price_override : $product->base_price);
                            @endphp
                            <button type="button"
                                    class="wf-pdp-size-btn {{ $firstVariant && $firstVariant->id === $v->id ? 'is-on' : '' }}"
                                    data-wf-variant="{{ $v->id }}"
                                    data-price="₹{{ number_format($vPrice / 100, 0) }}">
                                {{ $vLabel }}
                            </button>
                        @endforeach
                    </div>
                @else
                    <div style="font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;">UK Size Guide</div>
                    <div class="wf-pdp-sizes">
                        @foreach(['UK 6', 'UK 7', 'UK 8', 'UK 9', 'UK 10'] as $sz)
                            <span class="wf-pdp-size-btn">{{ $sz }}</span>
                        @endforeach
                    </div>
                @endif

                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:20px;">
                    <button type="button"
                            class="wf-btn-coral"
                            style="width:100%;"
                            data-wf-atc
                            data-demo="0"
                            data-product-id="{{ $product->id }}"
                            data-variant-id="{{ $firstVariant?->id ?? '' }}">
                        ADD TO CART
                    </button>
                    <button type="button"
                            class="wf-btn-white"
                            style="width:100%;"
                            data-wf-atc
                            data-buy-now="1"
                            data-demo="0"
                            data-product-id="{{ $product->id }}"
                            data-variant-id="{{ $firstVariant?->id ?? '' }}">
                        Buy it now
                    </button>
                </div>

                <div style="font-size:14px;line-height:1.6;color:#2c3144;border-top:2px solid #eef0f5;padding-top:16px;">
                    {!! nl2br(e($product->description ?: 'Limited-batch footwear built for all-day street comfort and bold standout style.')) !!}
                </div>
            </div>
        </div>

        <div class="wf-trust-grid" style="margin-top:44px;">
            @foreach($trustCards as $tc)
                <div class="wf-trust-card" style="background: {{ $tc['bg'] }};">
                    <div class="wf-trust-spot">
                        @if(!empty($tc['img']))
                            <img src="{{ $tc['img'] }}" alt="{{ $tc['title'] }}" loading="lazy">
                        @else
                            <svg viewBox="0 0 80 80" width="64" height="64" aria-hidden="true">
                                <rect x="14" y="26" width="52" height="36" rx="8" fill="#FFFFFF" stroke="#101421" stroke-width="3.5"/>
                                <path d="M24 44 L36 54 L56 34" fill="none" stroke="#FF5A4A" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        @endif
                    </div>
                    <h3>{{ $tc['title'] }}</h3>
                    <p>{{ $tc['body'] }}</p>
                </div>
            @endforeach
        </div>
    </main>

    <div class="wf-footer-mural">
        <img src="{{ $s['footer_mural_image'] ?? '/themes/walfredo/assets/footer-mural.webp' }}" alt="{{ $brandName }} mural" loading="lazy">
        <a href="{{ $storeUrl }}" class="wf-footer-bubble">Explore all drops ↑</a>
    </div>
    <div class="wf-toast" id="wf-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/walfredo/js/walfredo.js') }}?v=1" defer></script>
