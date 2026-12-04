@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'Oscuro Atelier');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $cats = ($vendorCategories ?? collect())->values();
    $pool = ($featuredProducts ?? collect())->isNotEmpty() ? $featuredProducts : ($products ?? collect());
    $fallbackRunway = asset('images/theme-editorial/fashion-runway.jpg');
    $fallbackEditorial = asset('images/theme-editorial/fashion-editorial.jpg');
    $navDefaultImg = $pool->first()?->images?->first()?->url ?? $vendor->banner_url ?? $fallbackRunway;
    $accountUrl = auth()->check() ? route('account') : route('login');
    $ordersUrl = auth()->check() ? route('orders.index') : route('login');
@endphp
<header data-bespoke-header="oscuro-editorial-ribbon" data-theme-id="oscuro-atelier" data-scrolled="false"
        class="k71-header oa-header sticky top-0 z-40 w-full">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 h-16 lg:h-[74px] flex items-center justify-between gap-3">
        {{-- Left Zone: Desktop Navigation Trigger & Selected Runway Departments / Mobile Menu --}}
        <div class="flex items-center gap-3 lg:gap-6 shrink-0">
            <button type="button" data-oa-menu-open aria-expanded="false" aria-controls="oa-nav-drawer"
                    class="inline-flex items-center gap-2 min-h-[38px] sm:min-h-[40px] px-2.5 sm:px-3 rounded-full border text-[10px] sm:text-[11px] font-mono uppercase tracking-[0.14em] sm:tracking-[0.18em] cursor-pointer transition hover:border-cyan-400/60"
                    style="background-color: rgba(11, 15, 26, 0.85); border-color: rgba(243, 239, 230, 0.16); color: var(--oa-ivory);">
                <span class="oa-cyan-dot" aria-hidden="true"></span>
                <span>Menu</span>
            </button>

            <nav class="hidden lg:flex items-center gap-5 text-[11px] font-mono uppercase tracking-[0.18em]" aria-label="Primary collections">
                <a href="{{ $storeCollectionUrl }}" class="hover:text-white transition" style="color: var(--oa-ivory);">Catalogue</a>
                @foreach($cats->take(3) as $cat)
                    <a href="{{ $catUrl($cat) }}" class="hover:text-white transition truncate max-w-[120px]" style="color: var(--oa-grey);">{{ $cat->name }}</a>
                @endforeach
            </nav>
        </div>

        {{-- Center Zone: Architectural Fashion Wordmark --}}
        <a href="{{ $storeHomeUrl }}" class="text-center min-w-0 px-1 group">
            <span class="block oa-display-title text-sm sm:text-2xl lg:text-[26px] tracking-[0.06em] sm:tracking-[0.14em] uppercase truncate" style="color: var(--oa-ivory);">
                {{ $storeName }}
            </span>
            <span class="hidden sm:block text-[9px] font-mono uppercase tracking-[0.32em] mt-0.5 transition" style="color: var(--oa-grey);">
                Atelier · {{ strtoupper($vendor->city ?? 'Flagship') }}
            </span>
        </a>

        {{-- Right Zone: Search, Real Account Route & Real Bag Drawer --}}
        <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
            <button type="button" data-k71-open="k71-search-modal" aria-label="Search garments"
                    class="min-w-[38px] min-h-[38px] sm:min-w-[40px] sm:min-h-[40px] px-2 sm:px-3 rounded-full border inline-flex items-center justify-center gap-1.5 text-[11px] font-mono uppercase tracking-wider cursor-pointer transition hover:border-cyan-400/60"
                    style="background-color: rgba(11, 15, 26, 0.72); border-color: rgba(243, 239, 230, 0.14); color: var(--oa-ivory);">
                @include('storefront.themes.partials.icon', ['name' => 'search', 'class' => 'w-3.5 h-3.5'])
                <span class="hidden xl:inline">Search</span>
            </button>

            <a href="{{ $accountUrl }}" aria-label="{{ auth()->check() ? 'My Account' : 'Sign In' }}"
               class="hidden sm:inline-flex items-center gap-1.5 min-h-[40px] px-3 rounded-full border text-[11px] font-mono uppercase tracking-wider transition hover:border-cyan-400/60"
               style="background-color: rgba(11, 15, 26, 0.72); border-color: rgba(243, 239, 230, 0.14); color: var(--oa-ivory);">
                @include('storefront.themes.partials.icon', ['name' => 'user', 'class' => 'w-3.5 h-3.5'])
                <span class="hidden lg:inline">{{ auth()->check() ? 'Account' : 'Sign In' }}</span>
            </a>

            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" aria-label="Shopping bag"
               class="min-h-[38px] sm:min-h-[40px] px-2.5 sm:px-3.5 rounded-full inline-flex items-center gap-1.5 sm:gap-2 text-[10px] sm:text-[11px] font-mono uppercase tracking-[0.12em] transition"
               style="background-color: var(--oa-ivory); color: var(--oa-black);">
                <span>Bag</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold" style="background-color: var(--oa-red); color: #ffffff;" data-k71-cart-count>{{ $cartCount ?? 0 }}</span>
            </a>
        </div>
    </div>
</header>

{{-- OSCURO ATELIER Dedicated Navigation Menu Drawer (Mobile + Desktop Curated Index) --}}
<div id="oa-nav-drawer" role="dialog" aria-modal="true" aria-hidden="true" aria-label="{{ $storeName }} navigation menu"
     class="hidden fixed inset-0 z-50 flex items-stretch justify-center p-2 sm:p-6">
    <div class="fixed inset-0 bg-black/82 backdrop-blur-md" data-oa-menu-close></div>

    <div class="oa-edge-panel oa-edge-panel-cyan relative z-10 w-full max-w-5xl max-h-full overflow-y-auto grid grid-cols-1 lg:grid-cols-12 p-5 sm:p-8 lg:p-10 gap-8 my-auto">
        <div class="lg:col-span-7 flex flex-col justify-between gap-8">
            <div class="space-y-6">
                <div class="flex items-center justify-between border-b pb-4" style="border-color: rgba(243, 239, 230, 0.12);">
                    <div class="flex items-center gap-2.5">
                        <span class="oa-cyan-dot" aria-hidden="true"></span>
                        <span class="text-[10px] font-mono uppercase tracking-[0.26em]" style="color: var(--oa-grey);">{{ $storeName }} · Index</span>
                    </div>
                    <button type="button" data-oa-menu-close aria-label="Close navigation menu"
                            class="min-w-[42px] min-h-[42px] px-3 rounded-full border text-xs font-mono uppercase cursor-pointer hover:border-cyan-400"
                            style="border-color: rgba(243, 239, 230, 0.2); color: var(--oa-ivory);">
                        Close ✕
                    </button>
                </div>

                <nav class="space-y-2" aria-label="Storefront index navigation">
                    <a href="{{ $storeHomeUrl }}" data-oa-nav-item data-oa-nav-img="{{ $navDefaultImg }}"
                       class="group flex items-baseline justify-between py-2.5 border-b transition" style="border-color: rgba(243, 239, 230, 0.08);">
                        <span class="oa-display-title text-2xl sm:text-4xl group-hover:text-rose-500 transition" style="color: var(--oa-ivory);">01 · Runway Overview</span>
                        <span class="text-xs font-mono" style="color: var(--oa-grey);">→</span>
                    </a>
                    <a href="{{ $storeCollectionUrl }}" data-oa-nav-item data-oa-nav-img="{{ $fallbackEditorial }}"
                       class="group flex items-baseline justify-between py-2.5 border-b transition" style="border-color: rgba(243, 239, 230, 0.08);">
                        <span class="oa-display-title text-2xl sm:text-4xl group-hover:text-rose-500 transition" style="color: var(--oa-red);">02 · All Garments</span>
                        <span class="text-xs font-mono" style="color: var(--oa-ivory);">{{ ($products ?? collect())->count() }} Pieces</span>
                    </a>
                    @foreach($cats->take(6) as $idx => $cat)
                        @php
                            $catImg = !empty($cat->sample_image) ? asset('storage/' . ltrim($cat->sample_image, '/')) : $navDefaultImg;
                        @endphp
                        <a href="{{ $catUrl($cat) }}" data-oa-nav-item data-oa-nav-img="{{ $catImg }}"
                           class="group flex items-baseline justify-between py-2.5 border-b transition" style="border-color: rgba(243, 239, 230, 0.08);">
                            <span class="oa-display-title text-xl sm:text-3xl group-hover:text-cyan-300 transition" style="color: var(--oa-ivory);">
                                {{ str_pad((string) ($idx + 3), 2, '0', STR_PAD_LEFT) }} · {{ $cat->name }}
                            </span>
                            <span class="text-xs font-mono" style="color: var(--oa-grey);">{{ $cat->products_count ?? '' }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 pt-2 text-[11px] font-mono uppercase">
                <a href="{{ $accountUrl }}" class="oa-btn-ghost !py-2.5 !min-h-[40px] w-full">
                    {{ auth()->check() ? 'My Account' : 'Client Login' }}
                </a>
                <a href="{{ $ordersUrl }}" class="oa-btn-ghost !py-2.5 !min-h-[40px] w-full">
                    Orders
                </a>
                <a href="{{ route('cart.index') }}" class="oa-btn-ivory !py-2.5 !min-h-[40px] w-full col-span-2 sm:col-span-1">
                    Bag (<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>)
                </a>
            </div>
        </div>

        {{-- Right Visual Preview Frame inside Navigation Overlay --}}
        <div class="hidden lg:flex lg:col-span-5 flex-col justify-between gap-4 rounded-2xl border p-4"
             style="background-color: var(--oa-black); border-color: rgba(243, 239, 230, 0.1);">
            <div class="aspect-[3/4] w-full rounded-xl overflow-hidden bg-black relative">
                <img id="oa-nav-preview-img" src="{{ $navDefaultImg }}" alt="{{ $storeName }} navigation highlight" class="w-full h-full object-cover transition duration-500">
                <div class="absolute inset-0 pointer-events-none" style="background: linear-gradient(180deg, transparent 55%, rgba(5, 6, 9, 0.9) 100%);"></div>
                <span class="absolute bottom-3 left-3 text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--oa-ivory);">
                    {{ $vendor->city ?? 'Studio Flagship' }} · {{ date('Y') }}
                </span>
            </div>
        </div>
    </div>
</div>
