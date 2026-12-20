@php
    $wfService = app(\App\Services\Storefront\Themes\WalfredoThemeService::class);
    $wfPayload = $wfService->buildPayload(
        $vendor ?? null,
        $config ?? [],
        $products ?? null,
        $vendorCategories ?? null,
        $forceDemo ?? false
    );
    $s = $wfPayload['settings'];
    $catalog = $wfPayload['catalog'];
    $sizes = $wfPayload['sizes'];
    $trustCards = $wfPayload['trust_cards'];

    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'WALFREDO');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#wf-top';
    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = (int) collect(session('guest_cart', []))->sum('quantity');
    }
    $heroArt = $s['hero_artwork_image'] ?? '';
    $storyImg = $catalog[0]['image'] ?? '';
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Inter:wght@400;500;600;700;800&family=Luckiest+Guy&family=Tilt+Warp&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/walfredo/css/walfredo.css') }}?v=1">

<div class="wf-root"
     id="wf-top"
     style="--wf-night: {{ $s['night_bg'] }}; --wf-coral: {{ $s['accent_coral'] }}; --wf-yellow: {{ $s['accent_yellow'] }}; --wf-sky: {{ $s['sky_band'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">

    {{-- 1. Floating Header --}}
    <header class="wf-header">
        <div class="wf-header-inner">
            <div class="wf-nav-left">
                <a href="{{ $storeUrl }}" class="wf-logo-badge">
                    <small>ORIGINALS</small>
                    <strong>{{ strtoupper(\Illuminate\Support\Str::limit($brandName, 12, '')) }}</strong>
                </a>
                <nav class="wf-nav-links" aria-label="Primary">
                    <a href="#wf-drops">Shop the drops</a>
                    <a href="#wf-sizes">Explore sizes</a>
                    <a href="#wf-story">Help</a>
                </nav>
            </div>

            <button type="button"
                    class="wf-cart-pill"
                    onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                    aria-label="Open Cart">
                <span>Cart</span>
                <span class="wf-cart-count" data-wf-cart-count>{{ $bagCount }}</span>
            </button>
        </div>
    </header>

    {{-- 2. Cloud-Split Comic Hero --}}
    <section class="wf-hero">
        <div class="wf-container">
            <div class="wf-hero-content">
                <span class="wf-hero-kicker">{{ $s['hero_kicker'] }}</span>
                <h1 class="wf-hero-line1">{{ $s['hero_line_1'] }}</h1>
                <div class="wf-hero-pop">{{ $s['hero_pop_word'] }}</div>
                <p class="wf-hero-sub">{{ $s['hero_subtitle'] }}</p>

                <div class="wf-hero-actions">
                    <a href="#wf-drops" class="wf-btn-coral">{{ $s['hero_cta_primary'] }}</a>
                    <a href="#wf-sizes" class="wf-btn-white">{{ $s['hero_cta_secondary'] }}</a>
                </div>
            </div>
        </div>

        {{-- Scalloped Cloud Edge (Desktop) --}}
        <svg class="wf-hero-cloud-edge" viewBox="0 0 120 700" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,0 L70,0 C110,40 110,95 65,130 C115,170 112,240 60,275 C116,315 114,385 64,420 C115,465 112,540 62,575 C108,615 104,670 60,700 L0,700 Z" fill="#FFFFFF"/>
        </svg>

        {{-- Right Illustrated / Product Artwork Panel --}}
        <div class="wf-hero-art-bg">
            @if($heroArt !== '')
                <img src="{{ $heroArt }}" alt="{{ $brandName }} hero artwork">
            @elseif(!empty($catalog[0]['image']))
                <img src="{{ $catalog[0]['image'] }}" alt="{{ $catalog[0]['title'] }}">
            @else
                <div class="wf-sticker-shoe">
                    <div style="font-size:58px;line-height:1;margin-bottom:6px;">👟</div>
                    <strong>NEW DROP</strong>
                    <span style="font-size:12px;font-weight:800;letter-spacing:.08em;">LIMITED PAIRS · {{ strtoupper($brandName) }}</span>
                </div>
            @endif
        </div>

        {{-- Bottom scalloped cloud transition into starry night --}}
        <svg class="wf-hero-bottom-wave" viewBox="0 0 1440 36" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,36 L0,18 Q90,0 180,18 T360,18 T540,18 T720,18 T900,18 T1080,18 T1260,18 T1440,18 L1440,36 Z" fill="{{ $s['night_bg'] }}"/>
        </svg>
    </section>

    {{-- 3. Midnight Starry Night Comic Product Card Grid --}}
    <section class="wf-drops-section" id="wf-drops">
        <div class="wf-container">
            <div class="wf-drops-grid">
                @foreach($catalog as $item)
                    <article class="wf-comic-card">
                        <a href="{{ $item['url'] }}" class="wf-comic-media" style="background: {{ $item['card_bg'] }};">
                            @if(!empty($item['image']))
                                <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                            @else
                                <div style="text-align:center;color:#fff;padding:18px;">
                                    <div style="font-size:54px;line-height:1;margin-bottom:6px;">👟</div>
                                    <div style="font-family:var(--wf-display);font-size:18px;letter-spacing:.04em;text-shadow:2px 2px 0 #101421;">{{ strtoupper($item['category']) }}</div>
                                </div>
                            @endif
                            @if($item['has_sale'] && $item['discount_pct'] > 0)
                                <span class="wf-comic-disc">{{ $item['discount_pct'] }}% OFF</span>
                            @endif
                        </a>

                        <div class="wf-comic-foot">
                            <a href="{{ $item['url'] }}" class="wf-comic-title">{{ $item['title'] }}</a>
                            <div class="wf-comic-meta">
                                <span>{{ $item['price_formatted'] }}</span>
                                @if($item['has_sale'])
                                    <s>{{ $item['compare_formatted'] }}</s>
                                @endif
                            </div>
                            <button type="button"
                                    class="wf-comic-add"
                                    data-wf-atc
                                    data-demo="{{ $item['is_demo'] ? '1' : '0' }}"
                                    data-product-id="{{ $item['numeric_id'] ?? '' }}"
                                    data-variant-id="{{ $item['variant_id'] ?? '' }}">
                                {{ $item['in_stock'] ? 'Add to Cart' : 'Sold Out' }}
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Slanted Sky-Blue Band (Sizes & Editions) --}}
    <section class="wf-sky-band" id="wf-sizes">
        <div class="wf-container">
            <h2 class="wf-sky-title">{{ $s['sky_heading'] }}</h2>
            <p class="wf-sky-sub">{{ $s['sky_subtitle'] }}</p>
            <div class="wf-size-pills">
                @foreach($sizes as $sz)
                    <a href="#wf-drops" class="wf-size-pill">{{ $sz }}</a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Framed Craftsmanship Story Card --}}
    <section class="wf-story-section" id="wf-story">
        <div class="wf-container">
            <div class="wf-story-card">
                <div>
                    <h2>{{ $s['story_heading'] }}</h2>
                    <p>{{ $s['story_body'] }}</p>
                    <div class="wf-story-sig">{{ $s['story_signature'] }}</div>
                    <div class="wf-story-dots" aria-hidden="true">
                        <span class="is-on"></span>
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
                <div class="wf-story-visual">
                    @if($storyImg)
                        <img src="{{ $storyImg }}" alt="{{ $brandName }} craftsmanship" loading="lazy">
                    @else
                        <div style="text-align:center;color:#fff;padding:24px;">
                            <div style="font-size:74px;line-height:1;">👟</div>
                            <div style="font-family:var(--wf-display);font-size:26px;margin-top:8px;letter-spacing:.04em;">{{ strtoupper($brandName) }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- 6. Four Pastel Comic Trust Cards --}}
    <section class="wf-trust-section">
        <div class="wf-container">
            <div class="wf-trust-grid">
                @foreach($trustCards as $tc)
                    <div class="wf-trust-card" style="background: {{ $tc['bg'] }};">
                        <div class="wf-trust-icon" aria-hidden="true">{{ $tc['icon'] }}</div>
                        <h3>{{ $tc['title'] }}</h3>
                        <p>{{ $tc['body'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. Starry Night Footer --}}
    <footer class="wf-footer">
        <div class="wf-container">
            <div class="wf-footer-grid">
                <div>
                    <a href="{{ $storeUrl }}" class="wf-logo-badge" style="margin-bottom:14px;">
                        <small>ORIGINALS</small>
                        <strong>{{ strtoupper(\Illuminate\Support\Str::limit($brandName, 12, '')) }}</strong>
                    </a>
                    <p style="font-size:13px;line-height:1.55;color:rgba(255,255,255,.72);margin:10px 0 12px;">
                        {{ $s['footer_tagline'] }}
                    </p>
                    @if(!empty($s['instagram_handle']))
                        <div style="font-size:13px;font-weight:700;color:#fff;">{{ $s['instagram_handle'] }}</div>
                    @endif
                </div>

                <div>
                    <h4>Explore</h4>
                    <ul>
                        <li><a href="#wf-drops">Shop the drops</a></li>
                        <li><a href="#wf-sizes">Size guide</a></li>
                        <li><a href="#wf-story">Our story</a></li>
                        <li><a href="{{ route('cart.index') }}">Cart ({{ $bagCount }})</a></li>
                        <li><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Order tracking</a></li>
                    </ul>
                </div>

                <div>
                    <h4>{{ $s['newsletter_heading'] }}</h4>
                    <form class="wf-news-pill" onsubmit="event.preventDefault(); this.reset(); return false;">
                        <input type="email" placeholder="Email address" aria-label="Email address">
                        <button type="submit" aria-label="Subscribe">→</button>
                    </form>
                    <p style="font-size:12px;color:rgba(255,255,255,.5);margin-top:8px;">No spam. Unsubscribe anytime.</p>
                </div>

                <div style="text-align:right;">
                    <div style="font-size:12px;color:rgba(255,255,255,.65);margin-bottom:6px;">Designed &amp; crafted by:</div>
                    <div class="wf-story-sig" style="font-size:36px;">{{ $s['story_signature'] }}</div>
                </div>
            </div>

            <div style="margin-top:36px;padding-top:18px;border-top:1px solid rgba(255,255,255,.1);display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;font-size:12px;color:rgba(255,255,255,.55);">
                <span>© {{ date('Y') }} {{ $brandName }}. All rights reserved.</span>
                <span>Terms · Privacy · Refund Policy</span>
            </div>
        </div>
    </footer>

    <div class="wf-footer-strip" aria-hidden="true"></div>
    <div class="wf-toast" id="wf-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/walfredo/js/walfredo.js') }}?v=1" defer></script>
