@php
    $auService = app(\App\Services\Storefront\Themes\AuroraThemeService::class);
    $auPayload = $auService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $forceDemo ?? false);
    $auSettings = $auPayload['settings'];
    $auProducts = $auPayload['products'];
    $auAccent = $auSettings['accent_color'] ?? '#5E4B3C';
    $auCats = collect($auProducts)->pluck('category')->filter()->unique()->values();
    $overlayAlpha = round(((int) ($auSettings['hero_overlay_opacity'] ?? 28)) / 100, 2);

    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = collect(session('guest_cart', []))->sum('quantity');
    }
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/aurora/css/aurora.css') }}?v=2">

<div class="aurora-cloth-root"
     x-data="{ activeCat: 'all', searchQ: '' }"
     style="--au-accent: {{ $auAccent }};">

    {{-- Announcement Strip --}}
    @if(!empty($auSettings['announcement_bar']))
        <div class="au-promo-strip">{{ $auSettings['announcement_bar'] }}</div>
    @endif

    {{-- Clean Boutique 3-Zone Header --}}
    <header class="au-header">
        <nav class="au-nav-list text-xs font-medium tracking-wider uppercase text-stone-700">
            <a href="#aurora-catalog" class="hover:text-black transition">New Arrivals</a>
            <a href="#aurora-categories" class="hover:text-black transition">Collections</a>
            <a href="#aurora-story" class="hover:text-black transition">Atelier</a>
        </nav>
        <div class="md:hidden text-xs font-semibold uppercase tracking-widest text-stone-700">
            <a href="#aurora-catalog">Shop</a>
        </div>

        <div style="text-align:center;">
            <a href="#aurora-top" class="au-brand-serif">{{ $auPayload['brand_name'] }}</a>
        </div>

        <div class="au-header-right text-xs font-medium uppercase tracking-wider">
            <a href="#aurora-catalog" class="hidden sm:inline text-stone-700 hover:text-black"
               onclick="setTimeout(() => document.getElementById('au-search-input')?.focus(), 200)">Search</a>
            @auth
                <a href="{{ route('orders.index') }}" class="hidden sm:inline text-stone-700 hover:text-black">Orders</a>
            @else
                <a href="{{ route('login') }}" class="hidden sm:inline text-stone-700 hover:text-black">Sign In</a>
            @endauth
            <button type="button"
                    onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                    class="px-3.5 py-2 rounded-full bg-[#141414] text-white font-semibold hover:opacity-85 transition cursor-pointer">
                Bag ({{ $bagCount }})
            </button>
        </div>
    </header>

    {{-- Full-Bleed Image or Animated GIF Clothing Hero (NO MP4 / VIDEO) --}}
    <section id="aurora-top" class="au-hero-stage">
        <img src="{{ $auSettings['hero_bg_image'] ?? '/themes/odaline/demo/looks/look-01.webp' }}"
             alt="{{ $auPayload['brand_name'] }} Collection"
             class="au-hero-img" />
        <div style="position:absolute;inset:0;background:linear-gradient(to top, rgba(20,16,12,{{ min(0.78, $overlayAlpha + 0.25) }}) 0%, rgba(20,16,12,{{ $overlayAlpha }}) 55%, rgba(20,16,12,0.12) 100%);pointer-events:none;"></div>

        <div class="au-hero-content-wrap">
            <div style="max-width:600px;">
                <span style="display:inline-block;font-size:11px;font-weight:600;letter-spacing:0.22em;text-transform:uppercase;color:rgba(255,255,255,0.88);margin-bottom:10px;">
                    {{ $auSettings['hero_kicker'] }}
                </span>
                <h1 style="font-family:var(--au-serif);font-size:clamp(2.8rem,6.2vw,5.2rem);line-height:0.98;font-weight:400;margin:0;color:#fff;">
                    {{ $auSettings['hero_title_line_1'] }}<br />
                    <em style="font-style:italic;">{{ $auSettings['hero_title_line_2'] }}</em>
                </h1>
                @if(!empty($auSettings['hero_subtitle']))
                    <p style="margin-top:16px;font-size:15px;line-height:1.6;color:rgba(255,255,255,0.86);max-width:440px;">
                        {{ $auSettings['hero_subtitle'] }}
                    </p>
                @endif
                <div style="margin-top:26px;display:flex;flex-wrap:wrap;gap:12px;">
                    <a href="#aurora-catalog"
                       style="display:inline-flex;align-items:center;padding:13px 28px;border-radius:999px;background:#FAF9F7;color:#141414;font-size:12px;font-weight:600;letter-spacing:0.14em;text-transform:uppercase;text-decoration:none;">
                        {{ $auSettings['primary_cta_label'] ?? 'Shop New Arrivals' }}
                    </a>
                    <a href="#aurora-story"
                       style="display:inline-flex;align-items:center;padding:13px 24px;border-radius:999px;border:1px solid rgba(255,255,255,0.45);color:#FAF9F7;font-size:12px;font-weight:500;letter-spacing:0.14em;text-transform:uppercase;text-decoration:none;backdrop-filter:blur(6px);">
                        Material Craft
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Wardrobe Collection Archive --}}
    <section id="aurora-catalog" style="max-width:1360px;margin:0 auto;padding:64px 20px;">
        <div id="aurora-categories" class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-8 border-b border-stone-200 mb-8">
            <div>
                <div style="font-size:11px;font-weight:600;letter-spacing:0.18em;text-transform:uppercase;color:var(--au-accent);">
                    READY TO WEAR · {{ count($auProducts) }} PIECES
                </div>
                <h2 style="font-family:var(--au-serif);font-size:clamp(2rem,3.4vw,3rem);line-height:1.08;margin:4px 0 0;">
                    New Season Wardrobe
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input id="au-search-input" type="search" x-model="searchQ" placeholder="Search garments..."
                       class="px-3.5 py-2 rounded-full border border-stone-300 bg-white text-xs w-44 focus:outline-none focus:border-stone-900">
                <button type="button" @click="activeCat = 'all'"
                        :class="activeCat === 'all' ? 'bg-[#141414] text-white border-[#141414]' : 'bg-white text-stone-700 border-stone-300'"
                        class="px-4 py-2 rounded-full border text-xs font-medium cursor-pointer">All</button>
                @foreach($auCats as $cat)
                    <button type="button" @click="activeCat = '{{ $cat }}'"
                            :class="activeCat === '{{ $cat }}' ? 'bg-[#141414] text-white border-[#141414]' : 'bg-white text-stone-700 border-stone-300'"
                            class="px-4 py-2 rounded-full border text-xs font-medium cursor-pointer">{{ $cat }}</button>
                @endforeach
            </div>
        </div>

        <div class="au-grid-4">
            @foreach($auProducts as $item)
                <article class="au-card"
                         x-show="(activeCat === 'all' || activeCat === '{{ addslashes($item['category']) }}') && (!searchQ.trim() || '{{ addslashes(strtolower($item['title'])) }}'.includes(searchQ.trim().toLowerCase()))">
                    <div class="au-card-media">
                        <a href="{{ $item['url'] }}" class="block w-full h-full">
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">
                        </a>
                        @if(!empty($item['sizes']))
                            <div class="au-quick-sizes">
                                @foreach($item['sizes'] as $idx => $sz)
                                    @php $vId = $item['variants'][$idx]['id'] ?? $item['variant_id'] ?? null; @endphp
                                    <button type="button"
                                            onclick="if (typeof window.k71QuickAdd === 'function' && {{ !empty($item['numeric_id']) ? 'true' : 'false' }}) { window.k71QuickAdd({{ $item['numeric_id'] ?? 0 }}, {{ $vId ?: 'null' }}, this); }"
                                            class="px-2 py-1 text-[10px] font-semibold uppercase border border-stone-200 rounded hover:bg-[#141414] hover:text-white transition cursor-pointer">
                                        {{ $sz }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="p-4 flex flex-col justify-between flex-1 gap-3">
                        <div>
                            <div class="text-[10px] font-semibold uppercase tracking-widest text-stone-500">{{ $item['category'] }}</div>
                            <a href="{{ $item['url'] }}" class="block text-sm font-medium text-[#141414] mt-1 hover:underline line-clamp-2">{{ $item['title'] }}</a>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                            <div class="flex items-baseline gap-2">
                                <span class="text-sm font-bold text-[#141414]">{{ $item['price_formatted'] }}</span>
                                @if(!empty($item['compare_formatted']))
                                    <span class="text-xs text-stone-400 line-through">{{ $item['compare_formatted'] }}</span>
                                @endif
                            </div>
                            @if(!empty($item['numeric_id']))
                                <button type="button"
                                        onclick="if (typeof window.k71QuickAdd === 'function') { window.k71QuickAdd({{ $item['numeric_id'] }}, {{ $item['variant_id'] ?: 'null' }}, this); }"
                                        class="px-3 py-1.5 rounded-full bg-[#141414] text-white text-[11px] font-semibold cursor-pointer">
                                    + Bag
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Split Material Story Section --}}
    <section id="aurora-story" style="background:var(--au-soft);border-top:1px solid var(--au-border);border-bottom:1px solid var(--au-border);padding:72px 20px;">
        <div style="max-width:1280px;margin:0 auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:40px;align-items:center;">
            <div style="aspect-ratio:4/5;border-radius:12px;overflow:hidden;background:#E9E3DA;display:flex;align-items:center;justify-content:center;padding:24px;">
                <img src="{{ $auProducts[1]['image'] ?? ($auSettings['hero_bg_image'] ?? '/themes/odaline/demo/looks/look-02.webp') }}" alt="Atelier craftsmanship" style="max-height:100%;object-fit:contain;" loading="lazy">
            </div>
            <div class="space-y-4">
                <span style="font-size:11px;font-weight:600;letter-spacing:0.18em;text-transform:uppercase;color:var(--au-accent);">ATELIER PHILOSOPHY</span>
                <h2 style="font-family:var(--au-serif);font-size:clamp(2rem,3.5vw,3.1rem);line-height:1.08;">
                    {{ $auSettings['editorial_heading'] ?? 'Cut from unbleached mill fabrics for movement and permanence.' }}
                </h2>
                <p style="font-size:15px;line-height:1.7;color:var(--au-muted);max-width:480px;">
                    {{ $auSettings['editorial_body'] ?? 'Every garment begins with natural fibre weight, clean seam finishing, and a silhouette designed to pair effortlessly across the wardrobe.' }}
                </p>
                <div class="grid grid-cols-3 gap-4 pt-4 border-t border-stone-300/70 text-xs">
                    <div><div class="font-bold">Natural Fibres</div><div class="text-stone-500 mt-0.5">Cotton &amp; Linen</div></div>
                    <div><div class="font-bold">Small Batch</div><div class="text-stone-500 mt-0.5">Tailored Finish</div></div>
                    <div><div class="font-bold">Easy Exchange</div><div class="text-stone-500 mt-0.5">Tracked Delivery</div></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Clean Boutique Footer --}}
    <footer style="padding:44px 20px;background:var(--au-bg);">
        <div style="max-width:1360px;margin:0 auto;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:20px;">
            <div>
                <div class="au-brand-serif" style="font-size:24px;">{{ $auPayload['brand_name'] }}</div>
                <p class="text-xs text-stone-500 mt-1">{{ $vendor?->city ? $vendor->city . ' · ' : '' }}Contemporary Clothing Storefront</p>
            </div>
            <div class="flex flex-wrap gap-6 text-xs font-medium text-stone-600">
                <a href="#aurora-catalog" class="hover:text-black">New Arrivals</a>
                <a href="#aurora-story" class="hover:text-black">Atelier</a>
                <a href="{{ route('cart.index') }}" class="hover:text-black">Shopping Bag</a>
            </div>
        </div>
    </footer>
</div>
