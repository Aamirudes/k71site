@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'Oscuro Atelier');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $accountUrl = auth()->check() ? route('account') : route('login');
@endphp
<footer data-bespoke-footer="oscuro-noir-closing" data-theme-id="oscuro-atelier"
        class="border-t mt-auto" style="background-color: #040508; border-color: rgba(243, 239, 230, 0.1);">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 py-12 sm:py-16 space-y-10">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-8 pb-8 border-b" style="border-color: rgba(243, 239, 230, 0.1);">
            <div class="space-y-2 min-w-0">
                <p class="text-[10px] font-mono uppercase tracking-[0.28em]" style="color: var(--oa-cyan);">Atelier Finale</p>
                <p class="oa-display-title text-3xl sm:text-5xl uppercase tracking-tight break-words" style="color: var(--oa-ivory);">
                    {{ $storeName }}
                </p>
            </div>
            <nav class="flex flex-wrap items-center gap-4 sm:gap-6 text-[11px] font-mono uppercase tracking-[0.18em]" aria-label="Footer navigation">
                <a href="{{ $storeHomeUrl }}" class="hover:text-white transition" style="color: var(--oa-grey);">Overview</a>
                <a href="{{ $storeCollectionUrl }}" class="hover:text-white transition" style="color: var(--oa-ivory);">Catalogue</a>
                <button type="button" data-k71-open="k71-search-modal" class="cursor-pointer hover:text-white transition uppercase" style="color: var(--oa-grey);">Search</button>
                <a href="{{ $accountUrl }}" class="hover:text-white transition" style="color: var(--oa-grey);">{{ auth()->check() ? 'Account' : 'Sign In' }}</a>
                <a href="{{ route('cart.index') }}" class="hover:text-rose-400 transition" style="color: var(--oa-red);">Bag (<span data-k71-cart-count>{{ $cartCount ?? 0 }}</span>)</a>
            </nav>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 text-[10px] font-mono uppercase tracking-[0.22em]" style="color: var(--oa-grey);">
            <span>{{ $vendor->city ?? 'India' }} · Luxury Apparel Storefront</span>
            <span>© {{ date('Y') }} {{ $storeName }}</span>
        </div>
    </div>
</footer>
