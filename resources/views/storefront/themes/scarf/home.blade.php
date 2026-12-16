@php
    $scService = app(\App\Services\Storefront\Themes\ScarfThemeService::class);
    $scPayload = $scService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $forceDemo ?? false);
    $scSettings = $scPayload['settings'];
    $scProducts = $scPayload['products'];
    $scAccent = $scSettings['accent_color'] ?? '#F95B0F';
    $popular = $scPayload['popular_pick'] ?? ($scProducts[0] ?? null);
    $ribbonItems = is_array($scSettings['ribbon_items'] ?? null) && !empty($scSettings['ribbon_items'])
        ? $scSettings['ribbon_items']
        : ['RETURNS EXTENDED TO 30 DAYS', 'SAFE SHOPPING — DIRECT UPI & COD', 'FAST PACKING AND SHIPPING'];

    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = collect(session('guest_cart', []))->sum('quantity');
    }

    $wishCount = auth()->check() ? \App\Models\Wishlist::where('user_id', auth()->id())->count() : 0;
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/scarf/css/scarf.css') }}?v=1">

<div class="scarf-root"
     style="--sc-orange: {{ $scAccent }};"
     x-data="{
        mobileMenu: false,
        searchOpen: false,
        searchQ: '',
        popularSize: '{{ $popular['sizes'][0] ?? 'UK 08' }}',
        popularVariantId: '{{ $popular['variant_id'] ?? '' }}',
        popularQty: 1,
        toastMsg: '',
        showToast(msg) {
            this.toastMsg = msg;
            setTimeout(() => { if (this.toastMsg === msg) this.toastMsg = ''; }, 2400);
        },
        copyPromo(code) {
            navigator.clipboard?.writeText(code);
            this.showToast('Copied voucher: ' + code);
        },
        async addPopular(redirectCheckout = false) {
            @if(!empty($popular) && empty($popular['is_demo']) && !empty($popular['numeric_id']))
                const res = await fetch('{{ route('cart.add') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({
                        product_id: {{ (int) $popular['numeric_id'] }},
                        variant_id: this.popularVariantId || null,
                        quantity: this.popularQty
                    })
                });
                const d = await res.json();
                if (d && d.success) {
                    if (redirectCheckout) {
                        window.location.href = '{{ route('checkout.index') }}';
                    } else if (typeof window.openK71Cart === 'function') {
                        window.openK71Cart();
                    } else {
                        window.location.href = '{{ route('cart.index') }}';
                    }
                }
            @else
                this.showToast('Added ' + this.popularQty + ' × ' + this.popularSize + ' to demo bag');
            @endif
        }
     }">

    {{-- Toast Feedback --}}
    <div x-show="toastMsg" x-cloak
         class="fixed top-20 right-5 z-50 px-4 py-2.5 rounded-full bg-neutral-900 text-white text-xs font-semibold shadow-lg"
         x-text="toastMsg"></div>

    {{-- Top White Utility Header --}}
    <header class="sc-header" id="scarf-top">
        <div class="sc-container sc-header-inner">
            <button type="button" @click="mobileMenu = !mobileMenu" class="md:hidden sc-icon-btn" aria-label="Toggle Menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="7" x2="21" y2="7"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="17" x2="21" y2="17"/></svg>
            </button>

            <a href="#scarf-top" class="sc-brand-wrap">
                <span>{{ $scPayload['brand_name'] }}</span>
            </a>

            <nav class="sc-nav" aria-label="Main navigation">
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Track Order</a>
                <a href="#scarf-popular">Recently View Products</a>
                <a href="#scarf-promo">Special Offers</a>
                <a href="#scarf-stories">Community Stories</a>
                <a href="#scarf-help">Contact Us</a>
            </nav>

            <div class="sc-header-actions">
                <button type="button" @click="searchOpen = !searchOpen" class="sc-icon-btn" aria-label="Search footwear">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                </button>
                <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="hidden md:inline-flex sc-icon-btn" aria-label="Account">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/></svg>
                </a>
                <a href="{{ route('wishlist.index') }}" class="hidden md:inline-flex sc-icon-btn" aria-label="Wishlist">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-4.5-9-9.5C1.5 7.7 4.4 4.5 8 4.5c2 0 3.4 1 4 2.2.6-1.2 2-2.2 4-2.2 3.6 0 6.5 3.2 5 7-2 5-9 9.5-9 9.5Z"/></svg>
                    <span class="sc-badge">{{ $wishCount }}</span>
                </a>
                <button type="button"
                        onclick="if(window.openK71Cart) window.openK71Cart(); else location.href='{{ route('cart.index') }}';"
                        class="sc-icon-btn" aria-label="Shopping Cart">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    <span class="sc-badge">{{ $bagCount }}</span>
                </button>
            </div>
        </div>

        {{-- Expandable Quick Search --}}
        <div x-show="searchOpen" x-cloak class="border-t border-neutral-100 bg-white px-5 py-3">
            <div class="sc-container flex items-center gap-3">
                <input type="search" x-model="searchQ" placeholder="Search sneakers, boots, loafers..."
                       class="flex-1 h-10 px-4 rounded-full bg-neutral-100 text-sm outline-none focus:ring-2 focus:ring-orange-500">
                <a href="#scarf-collection" @click="searchOpen = false" class="px-4 py-2 rounded-full bg-black text-white text-xs font-semibold">Go</a>
            </div>
        </div>

        {{-- Mobile Menu Drawer --}}
        <div x-show="mobileMenu" x-cloak class="md:hidden border-t border-neutral-100 bg-white px-5 py-4 space-y-3 text-sm font-medium">
            <a href="#scarf-collection" @click="mobileMenu = false" class="block py-1">Explore Collection</a>
            <a href="#scarf-stories" @click="mobileMenu = false" class="block py-1">Community Stories</a>
            <a href="#scarf-popular" @click="mobileMenu = false" class="block py-1">Today's Popular Picks</a>
            <a href="#scarf-promo" @click="mobileMenu = false" class="block py-1">Special Offers</a>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="block py-1">Track Order / Account</a>
        </div>
    </header>

    {{-- Crisp White Centered Footwear Hero + Diagonal Corner Ribbons --}}
    <section class="sc-hero">
        <div class="sc-corner-ribbon sc-corner-ribbon--tr">SHOPPING DAYS &nbsp;•&nbsp; SHOPPING DAYS</div>
        <div class="sc-corner-ribbon sc-corner-ribbon--bl">SHOPPING DAYS &nbsp;•&nbsp; SHOPPING DAYS</div>

        <div class="sc-hero-inner">
            <div class="sc-stars-row" aria-label="5 out of 5 stars">★★★★★</div>
            <p class="sc-trust-text">{{ $scSettings['trust_text'] }}</p>

            <h1 class="sc-hero-title">
                {{ $scSettings['hero_title_line_1'] }}<br>
                {{ $scSettings['hero_title_line_2'] }}
            </h1>

            <div class="sc-hero-shoe-stage">
                <img src="{{ $scSettings['hero_shoe_image'] }}"
                     alt="{{ $scPayload['brand_name'] }} Featured Footwear"
                     class="sc-hero-shoe">
            </div>

            <a href="#scarf-collection" class="sc-shop-pill">{{ $scSettings['hero_cta_label'] }}</a>
        </div>
    </section>

    <div class="sc-hero-curve" aria-hidden="true"></div>

    {{-- Full-Width Orange Scrolling Banner --}}
    <div class="sc-marquee-band" aria-label="Store highlights">
        <div class="sc-marquee-track">
            @for($loopCopy = 0; $loopCopy < 2; $loopCopy++)
                @foreach($ribbonItems as $rb)
                    <span class="sc-marquee-item">
                        <span>🍁</span>
                        <span>{{ $rb }}</span>
                    </span>
                @endforeach
            @endfor
        </div>
    </div>

    {{-- Explore All Collection (3-Column Footwear Cards) --}}
    <section class="sc-section" id="scarf-collection">
        <div class="sc-container">
            <div class="sc-section-head">
                <h2 class="sc-section-title">Explore All Collection</h2>
                <p class="sc-section-sub">Unmatched design—superior performance and customer satisfaction in one.</p>
            </div>

            <div class="sc-grid-3">
                @foreach($scProducts as $item)
                    <article class="sc-card"
                             x-show="!searchQ || @js(strtolower($item['title'])).includes(searchQ.toLowerCase())">
                        <a href="{{ $item['url'] }}" class="sc-card-media">
                            @if(!empty($item['has_sale']))
                                <span class="sc-sale-pill">Sale</span>
                            @endif
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                        </a>
                        <div class="sc-card-body">
                            <a href="{{ $item['url'] }}" class="sc-card-title">{{ $item['title'] }}</a>
                            <div class="sc-card-stars">★★★★★</div>
                            <div class="sc-card-price-row">
                                <span class="sc-price-now">{{ $item['price_formatted'] }}</span>
                                @if(!empty($item['compare_formatted']))
                                    <span class="sc-price-old">{{ $item['compare_formatted'] }}</span>
                                @endif
                            </div>
                            <a href="{{ $item['url'] }}" class="sc-btn-select">Select options</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Community Stories (4 Portrait Overlay Cards) --}}
    <section class="sc-section pt-2" id="scarf-stories">
        <div class="sc-container">
            <div class="sc-section-head">
                <h2 class="sc-section-title">Community Stories</h2>
                <p class="sc-section-sub">Express your style with our standout collection—fashion meets sophistication.</p>
            </div>

            <div class="sc-stories-grid">
                @foreach(array_slice($scProducts, 0, 4) as $story)
                    <a href="{{ $story['url'] }}" class="sc-story-card">
                        <img src="{{ $story['image'] }}" alt="{{ $story['title'] }}" class="sc-story-bg" loading="lazy">
                        <div class="sc-story-overlay">
                            <img src="{{ $story['image'] }}" alt="" class="sc-story-thumb">
                            <div class="sc-story-meta">
                                <div class="sc-story-name">{{ $story['title'] }}</div>
                                <div class="sc-story-price">{{ $story['price_formatted'] }}</div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Today's Popular Picks Interactive Split Configurator --}}
    @if($popular)
        <section class="sc-section pt-2" id="scarf-popular">
            <div class="sc-container">
                <div class="sc-section-head">
                    <h2 class="sc-section-title">Today's Popular Picks</h2>
                    <p class="sc-section-sub">Express your style with our standout collection—fashion meets sophistication.</p>
                </div>

                <div class="sc-popular-split">
                    <div class="sc-popular-photo">
                        <img src="{{ $popular['image'] }}" alt="{{ $popular['title'] }}">
                    </div>

                    <div class="sc-popular-box">
                        @if(!empty($popular['has_sale']))
                            <span class="sc-inline-sale">Sale</span>
                        @endif

                        <h3 class="sc-popular-title">{{ $popular['title'] }}</h3>

                        <div class="flex items-center gap-3 mb-2">
                            <span class="text-lg font-bold" style="color: var(--sc-orange);">{{ $popular['price_formatted'] }}</span>
                            @if(!empty($popular['compare_formatted']))
                                <span class="text-sm text-neutral-400 line-through">{{ $popular['compare_formatted'] }}</span>
                            @endif
                        </div>

                        <div class="sc-size-label">Size</div>
                        <div class="sc-size-row">
                            @if(!empty($popular['variants']))
                                @foreach($popular['variants'] as $vIdx => $vOpt)
                                    <button type="button"
                                            class="sc-size-pill"
                                            :class="{ 'is-active': popularVariantId == '{{ $vOpt['id'] }}' }"
                                            @click="popularVariantId = '{{ $vOpt['id'] }}'; popularSize = '{{ $vOpt['label'] }}'">
                                        {{ $vOpt['label'] }}
                                    </button>
                                @endforeach
                            @else
                                @foreach(($popular['sizes'] ?? ['UK 08', 'UK 09', 'UK 10', 'UK 11']) as $sOpt)
                                    <button type="button"
                                            class="sc-size-pill"
                                            :class="{ 'is-active': popularSize === '{{ $sOpt }}' }"
                                            @click="popularSize = '{{ $sOpt }}'">
                                        {{ $sOpt }}
                                    </button>
                                @endforeach
                            @endif
                        </div>

                        <div class="sc-qty-buy-row">
                            <div class="sc-qty-box">
                                <button type="button" @click="if (popularQty > 1) popularQty--" aria-label="Decrease quantity">−</button>
                                <span x-text="popularQty">1</span>
                                <button type="button" @click="popularQty++" aria-label="Increase quantity">+</button>
                            </div>
                            <button type="button" @click="addPopular(false)" class="sc-btn-orange-soft">Add to cart</button>
                            <a href="{{ route('wishlist.index') }}" class="sc-icon-btn border border-neutral-200" aria-label="Save to wishlist">♡</a>
                        </div>

                        <button type="button" @click="addPopular(true)" class="sc-btn-orange-solid mb-4">Buy it now</button>

                        <div>
                            <a href="{{ $popular['url'] }}" class="text-xs font-bold text-neutral-900 hover:underline">View Full Details »</a>
                        </div>
                    </div>
                </div>

                <div class="sc-trust-box">
                    <div class="sc-trust-col">
                        <span class="sc-trust-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/></svg>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-neutral-900 mb-0.5">Free Shipping</div>
                            <div class="text-xs text-neutral-500">Fast dispatched delivery from {{ $scPayload['brand_name'] }}.</div>
                        </div>
                    </div>
                    <div class="sc-trust-col">
                        <span class="sc-trust-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-neutral-900 mb-0.5">Easy Size Exchanges</div>
                            <div class="text-xs text-neutral-500">Hassle-free UK footwear size swaps on unworn pairs.</div>
                        </div>
                    </div>
                    <div class="sc-trust-col">
                        <span class="sc-trust-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        </span>
                        <div>
                            <div class="text-xs font-bold text-neutral-900 mb-0.5">Support Online</div>
                            <div class="text-xs text-neutral-500">Direct vendor sizing assistance & order tracking.</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Big Promotion Voucher Strip --}}
    <section class="py-4" id="scarf-promo">
        <div class="sc-container">
            <div class="sc-promo-banner">
                <h2 class="text-xl font-bold text-neutral-900 leading-tight max-w-xs">{{ $scSettings['promo_heading'] }}</h2>
                <p class="text-xs text-neutral-500 max-w-sm leading-relaxed">{{ $scSettings['promo_subtext'] }}</p>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" @click="copyPromo('{{ $scSettings['promo_code'] }}')" class="sc-voucher-btn">
                        <span>❐</span>
                        <span>{{ $scSettings['promo_code'] }}</span>
                    </button>
                    <a href="#scarf-collection" class="sc-shop-pill" style="min-height:44px;">Shop Sale</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Help Center --}}
    <section class="sc-help-section" id="scarf-help">
        <div class="sc-container">
            <p class="text-xs text-neutral-500 mb-1">Have a question?</p>
            <h2 class="text-2xl font-bold text-neutral-900 mb-2">Help Center</h2>
            <p class="text-xs text-neutral-600 max-w-md mb-4 leading-relaxed">
                Need help with UK sizing, leather finish, or your dispatch timeline? Reach {{ $scPayload['brand_name'] }} directly below.
            </p>
            <div class="flex items-center -space-x-2 mb-3">
                @foreach(['#111111', '#f95b0f', '#4b5563', '#0f766e'] as $idx => $dot)
                    <span class="w-8 h-8 rounded-full border-2 border-white flex items-center justify-center text-[10px] font-bold text-white"
                          style="background:{{ $dot }}">S{{ $idx + 1 }}</span>
                @endforeach
            </div>
            <p class="text-xs text-neutral-500 mb-4">{{ $scSettings['help_hours'] }}</p>
            <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="sc-btn-contact-orange">Contact Us</a>
        </div>
    </section>

    {{-- Clean 3-Column Footwear Footer --}}
    <footer class="sc-footer">
        <div class="sc-container">
            <div class="sc-footer-grid">
                <div>
                    <div class="sc-footer-title">Help Customers</div>
                    <p class="text-xs text-neutral-500 leading-relaxed mb-3 max-w-xs">
                        Shop verified footwear directly from {{ $scPayload['brand_name'] }} on K71 Marketplace.
                    </p>
                    <p class="text-xs font-semibold text-neutral-800">{{ $vendor?->city ?? 'India' }} Dispatch Studio</p>
                </div>

                <div>
                    <div class="sc-footer-title">Our Company</div>
                    <ul class="sc-footer-links">
                        <li><a href="#scarf-collection">Explore Footwear</a></li>
                        <li><a href="#scarf-stories">Community Stories</a></li>
                        <li><a href="#scarf-popular">Today's Popular Picks</a></li>
                        <li><a href="{{ auth()->check() ? route('orders.index') : route('login') }}">Track Order</a></li>
                        <li><a href="{{ route('wishlist.index') }}">Saved Pairs</a></li>
                    </ul>
                </div>

                <div>
                    <div class="sc-footer-title">Store Highlights</div>
                    <p class="text-xs text-neutral-500 leading-relaxed mb-3">
                        Use code <strong>{{ $scSettings['promo_code'] }}</strong> during special footwear drops. Clean packaging & transparent tracking included.
                    </p>
                </div>
            </div>

            <div class="mt-10 pt-5 border-t border-neutral-100 flex flex-wrap items-center justify-between gap-4 text-xs text-neutral-500">
                <span>© {{ date('Y') }} {{ $scPayload['brand_name'] }}. All rights reserved.</span>
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-neutral-700">
                    <span class="px-2 py-1 rounded bg-neutral-100">UPI</span>
                    <span class="px-2 py-1 rounded bg-neutral-100">VISA</span>
                    <span class="px-2 py-1 rounded bg-neutral-100">RUPAY</span>
                    <span class="px-2 py-1 rounded bg-neutral-100">COD</span>
                </div>
            </div>
        </div>
    </footer>

    {{-- Mobile Bottom Sticky Bar (Matching Scarf Mobile Reference) --}}
    <nav class="sc-mobile-bottom" aria-label="Mobile quick navigation">
        <a href="#scarf-top" class="sc-mobile-tab">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
            <span>Home</span>
        </a>
        <a href="#scarf-collection" class="sc-mobile-tab">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="7" height="7" rx="1"/><rect x="14" y="4" width="7" height="7" rx="1"/><rect x="3" y="13" width="7" height="7" rx="1"/><rect x="14" y="13" width="7" height="7" rx="1"/></svg>
            <span>Shop</span>
        </a>
        <a href="{{ route('wishlist.index') }}" class="sc-mobile-tab">
            <span class="relative inline-flex">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-4.5-9-9.5C1.5 7.7 4.4 4.5 8 4.5c2 0 3.4 1 4 2.2.6-1.2 2-2.2 4-2.2 3.6 0 6.5 3.2 5 7-2 5-9 9.5-9 9.5Z"/></svg>
                <span class="sc-badge" style="top:-6px;right:-9px;">{{ $wishCount }}</span>
            </span>
            <span>Wishlist</span>
        </a>
        <a href="{{ auth()->check() ? route('orders.index') : route('login') }}" class="sc-mobile-tab">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/></svg>
            <span>Account</span>
        </a>
    </nav>
</div>
