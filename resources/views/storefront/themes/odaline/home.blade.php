@php
    $odService = app(\App\Services\Storefront\Themes\OdalineLookbookService::class);
    $odPayload = $odService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $forceDemo ?? false);
    $odSettings = $odPayload['settings'];
    $odLooks = $odPayload['looks'];
    $odAllProducts = $odPayload['products'];
    $odCategories = collect($odAllProducts)->pluck('category')->filter()->unique()->values();
    $initialIdx = (int) $odPayload['initial_index'];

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
<link rel="stylesheet" href="{{ asset('themes/odaline/css/odaline.css') }}?v=1">

<div id="odaline-top"
     class="odaline-root"
     data-odaline-root
     data-cart-add-url="{{ route('cart.add') }}"
     data-wishlist-toggle-url="{{ route('wishlist.toggle') }}"
     data-authenticated="{{ auth()->check() ? '1' : '0' }}"
     style="--od-accent: {{ $odSettings['accent_color'] ?? '#9A845C' }};">

    <script id="odaline-payload" type="application/json">@json($odPayload)</script>

    {{-- 1. Slim Hairline Nav --}}
    @include('storefront.themes.odaline.partials.nav')

    {{-- 2. Main Split Canvas: Vertical/Horizontal Synced Rail + 8-Model CSS 3D Runway Stage --}}
    <main class="od-hero-shell" aria-label="Interactive Runway Lookbook">
        {{-- Desktop Left Rail sits as column 1; Mobile Horizontal Rail renders cleanly at bottom --}}
        @include('storefront.themes.odaline.partials.product_rail')

        <section class="od-stage" data-od-stage aria-roledescription="carousel" aria-label="Runway Looks Queue">
            @if(!empty($odSettings['show_film_grain']))
                <div class="od-grain" aria-hidden="true"></div>
                <div class="od-fog-drift" aria-hidden="true"></div>
            @endif
            <div class="od-floor-mist" aria-hidden="true"></div>

            {{-- Season Header (Top-Right on Tablet/Desktop, Compact Top on Mobile) --}}
            <div class="od-season-box">
                <span class="od-kicker">{{ $odSettings['collection_kicker'] }}</span>
                <h1 class="od-season-title">{{ $odSettings['season_title'] }}</h1>
                @if(!empty($odSettings['season_description']))
                    <p class="od-season-desc">{{ $odSettings['season_description'] }}</p>
                @endif
            </div>

            {{-- 8 Receding Runway Model Cutouts Driven By Single `progress` --}}
            <div class="od-queue" aria-live="polite">
                @foreach($odLooks as $idx => $look)
                    @php $shouldEager = abs($idx - $initialIdx) <= 2; @endphp
                    <div class="od-model {{ $shouldEager ? '' : '' }}"
                         data-od-model="{{ $idx }}"
                         style="--od-z: {{ 28 - abs($idx - $initialIdx) * 3 }};">
                        <div class="od-model-figure">
                            <div class="od-model-skeleton" aria-hidden="true"></div>
                            <img class="od-model-img"
                                 src="{{ $look['model_image'] }}"
                                 loading="{{ $shouldEager ? 'eager' : 'lazy' }}"
                                 fetchpriority="{{ $idx === $initialIdx ? 'high' : 'auto' }}"
                                 alt="{{ $look['code'] }} — {{ $look['title'] }}"
                                 draggable="false"
                                 onload="this.closest('[data-od-model]')?.classList.add('is-loaded')"
                                 onerror="this.closest('[data-od-model]')?.classList.add('is-loaded')" />
                            <div class="od-model-fog" aria-hidden="true"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Bottom-Left Minimal Dots & Subtle Controls --}}
            <div class="od-look-dots" role="tablist" aria-label="Select Runway Look">
                <button type="button" class="od-nav-btn" data-od-prev aria-label="Previous look" style="min-width:28px;min-height:28px;color:rgba(250,248,244,0.8);padding:0;">‹</button>
                @foreach($odLooks as $idx => $look)
                    <button type="button"
                            class="od-look-dot {{ $idx === $initialIdx ? 'is-active' : '' }}"
                            data-od-dot="{{ $idx }}"
                            aria-label="Jump to {{ $look['code'] }}"
                            aria-current="{{ $idx === $initialIdx ? 'true' : 'false' }}"></button>
                @endforeach
                <button type="button" class="od-nav-btn" data-od-next aria-label="Next look" style="min-width:28px;min-height:28px;color:rgba(250,248,244,0.8);padding:0;">›</button>
            </div>

            {{-- Bottom-Right Oversized LOOK Counter Roller & SHOP THE LOOK CTA --}}
            <div class="od-look-hud">
                <div class="od-look-counter" aria-label="Current look number">
                    <span>LOOK</span>
                    <span class="od-digit-window" aria-hidden="true">
                        <span class="od-digit-strip" data-od-digit-tens>
                            @for($d = 0; $d <= 9; $d++)<span>{{ $d }}</span>@endfor
                        </span>
                    </span>
                    <span class="od-digit-window" aria-hidden="true">
                        <span class="od-digit-strip" data-od-digit-ones>
                            @for($d = 0; $d <= 9; $d++)<span>{{ $d }}</span>@endfor
                        </span>
                    </span>
                </div>
                <button type="button" class="od-shop-look-btn" data-od-open-sheet>
                    SHOP THE LOOK
                </button>
            </div>

            {{-- Desktop DRAG Floating Cursor --}}
            <div class="od-drag-cursor" data-od-cursor aria-hidden="true">DRAG</div>
        </section>
    </main>

    {{-- 3. Below-the-Fold Storefront Collection Archive (Real Products, Search, Filters) --}}
    <section id="odaline-catalog" class="od-section">
        <div class="od-container">
            <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:28px;">
                <div>
                    <span class="od-kicker">{{ $odSettings['collection_kicker'] }} ARCHIVE</span>
                    <h2 style="font-size:clamp(22px,2.4vw,32px);font-weight:300;letter-spacing:0.18em;text-transform:uppercase;margin:0;">
                        COMPLETE COLLECTION ({{ count($odAllProducts) }})
                    </h2>
                </div>

                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <input type="search"
                           data-od-archive-search
                           placeholder="Filter pieces..."
                           aria-label="Filter collection pieces"
                           style="min-height:44px;padding:0 14px;border:1px solid var(--od-hairline-strong);background:var(--od-nav-bg);color:var(--od-ink);font-family:var(--od-font-sans);font-size:11px;letter-spacing:0.12em;text-transform:uppercase;outline:none;width:190px;" />

                    <button type="button"
                            data-od-cat-filter="all"
                            class="od-sheet-btn-outline"
                            style="border-color:var(--od-ink);">ALL</button>
                    @foreach($odCategories as $catName)
                        <button type="button"
                                data-od-cat-filter="{{ $catName }}"
                                class="od-sheet-btn-outline">{{ mb_strtoupper($catName) }}</button>
                    @endforeach
                </div>
            </div>

            <div class="od-archive-grid">
                @forelse($odAllProducts as $prod)
                    <article class="od-archive-card"
                             data-od-archive-card
                             data-title="{{ $prod['title'] }}"
                             data-cat="{{ $prod['category'] }}">
                        <div class="od-archive-thumb">
                            <a href="{{ $prod['url'] ?? '#' }}" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                                <img src="{{ $prod['image'] }}" alt="{{ $prod['title'] }}" loading="lazy" />
                            </a>
                            @if(!empty($prod['variants']))
                                <div class="od-archive-quickbar">
                                    @foreach(array_slice($prod['variants'], 0, 5) as $v)
                                        <button type="button"
                                                class="od-size-chip"
                                                onclick="if (typeof window.k71QuickAdd === 'function' && {{ !empty($prod['numeric_id']) ? 'true' : 'false' }}) { window.k71QuickAdd({{ $prod['numeric_id'] ?? 0 }}, {{ $v['id'] ?? 'null' }}, this); }">
                                            {{ $v['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <span style="font-size:8.5px;letter-spacing:0.18em;color:var(--od-muted);text-transform:uppercase;">{{ $prod['category'] }}</span>
                                @if(!empty($prod['variants']))
                                    <span style="font-size:8px;letter-spacing:0.12em;color:var(--od-accent);">{{ count($prod['variants']) }} SIZES</span>
                                @endif
                            </div>
                            <a href="{{ $prod['url'] ?? '#' }}" style="display:block;font-size:11.5px;letter-spacing:0.12em;text-transform:uppercase;color:var(--od-ink);text-decoration:none;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                {{ $prod['title'] }}
                            </a>
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-top:8px;padding-top:8px;border-top:1px solid var(--od-hairline);">
                                @if(!empty($odSettings['show_prices']))
                                    <span style="font-size:11.5px;color:var(--od-ink);font-weight:500;">{{ $prod['price_formatted'] }}</span>
                                @else
                                    <span></span>
                                @endif
                                <div style="display:flex;align-items:center;gap:4px;">
                                    <button type="button" class="od-icon-btn" data-od-add="{{ $prod['id'] }}" aria-label="Add {{ $prod['title'] }}" style="min-width:34px;min-height:34px;border:1px solid var(--od-hairline);">+</button>
                                    @if(!empty($odSettings['show_wishlist']))
                                        <button type="button" class="od-icon-btn" data-od-wish="{{ $prod['id'] }}" aria-label="Wishlist {{ $prod['title'] }}" style="min-width:34px;min-height:34px;">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <path d="M12 21s-6.8-4.35-9.2-8.2C.9 9.7 2.5 5.5 6.4 5.1c2-.2 3.8.8 5.6 2.8 1.8-2 3.6-3 5.6-2.8 3.9.4 5.5 4.6 3.6 7.7C18.8 16.65 12 21 12 21z" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div style="grid-column:1 / -1;padding:48px;text-align:center;font-family:var(--od-font-serif);font-size:18px;color:var(--od-muted);">
                        Collection catalog pieces will appear once published in this storefront.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- 4. Editorial Season Journal --}}
    <section id="odaline-journal" class="od-section" style="background:var(--od-nav-bg);">
        <div class="od-container" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:36px;align-items:center;">
            <div>
                <span class="od-kicker">{{ $odSettings['journal_label'] ?? 'JOURNAL' }} · {{ $odSettings['collection_kicker'] }}</span>
                <h2 style="font-size:clamp(22px,2.5vw,34px);font-weight:300;letter-spacing:0.18em;text-transform:uppercase;margin:8px 0 14px;">
                    {{ $odSettings['season_title'] }}
                </h2>
                <p style="font-family:var(--od-font-serif);font-size:18px;line-height:1.65;color:rgba(20,17,15,0.8);max-width:520px;">
                    {{ $odSettings['season_description'] }}
                </p>
                @if(!empty($vendor?->city))
                    <p style="margin-top:16px;font-size:10px;letter-spacing:0.2em;text-transform:uppercase;color:var(--od-muted);">
                        {{ $vendor->shop_name }} · {{ $vendor->city }}
                    </p>
                @endif
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div style="background:var(--od-ivory);border:1px solid var(--od-hairline);padding:16px;aspect-ratio:3/4;display:flex;align-items:flex-end;justify-content:center;">
                    <img src="{{ $odLooks[0]['model_image'] ?? '/themes/odaline/demo/looks/look-01.webp' }}" alt="Editorial frame one" style="max-height:100%;object-fit:contain;" loading="lazy" />
                </div>
                <div style="background:var(--od-sand);border:1px solid var(--od-hairline);padding:16px;aspect-ratio:3/4;display:flex;align-items:flex-end;justify-content:center;">
                    <img src="{{ $odLooks[2]['model_image'] ?? '/themes/odaline/demo/looks/look-03.webp' }}" alt="Editorial frame two" style="max-height:100%;object-fit:contain;" loading="lazy" />
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Minimal Quiet-Luxury Footer --}}
    <footer style="padding:36px 24px calc(36px + env(safe-area-inset-bottom, 0px));background:var(--od-ivory);border-top:1px solid var(--od-hairline);">
        <div class="od-container" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;">
            <div>
                <div class="od-wordmark" style="padding:0;">{{ $odPayload['wordmark'] }}</div>
                <div style="font-size:10px;letter-spacing:0.16em;text-transform:uppercase;color:var(--od-muted);margin-top:6px;">
                    {{ $odSettings['collection_kicker'] }} · {{ $odSettings['season_title'] }}
                </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:20px;font-size:10px;letter-spacing:0.18em;text-transform:uppercase;">
                <a href="#odaline-top" style="color:var(--od-ink);text-decoration:none;">RUNWAY</a>
                <a href="#odaline-catalog" style="color:var(--od-ink);text-decoration:none;">COLLECTION</a>
                <a href="{{ route('cart.index') }}" style="color:var(--od-ink);text-decoration:none;">BAG</a>
                <a href="{{ route('home') }}" style="color:var(--od-muted);text-decoration:none;">K71 MARKETPLACE</a>
            </div>
        </div>
    </footer>

    {{-- Bottom Sheet Drawer --}}
    @include('storefront.themes.odaline.partials.look_sheet')

    <script src="{{ asset('themes/odaline/js/odaline.js') }}?v=1" defer></script>
</div>
