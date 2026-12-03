@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'Noir Atelier');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
@endphp

<footer data-bespoke-footer="noir-atelier-maison-closing" data-theme-id="noir-atelier"
        class="border-t mt-12 pb-20 lg:pb-12 pt-14 px-4 sm:px-6 lg:px-10"
        style="background-color: var(--t-surface); border-color: var(--t-border); color: var(--t-text);">
    <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-12 gap-8 pb-10 border-b" style="border-color: var(--t-border);">
        <div class="md:col-span-5 space-y-3">
            <h3 class="k71-heading text-2xl tracking-[0.14em] uppercase">{{ $storeName }}</h3>
            <p class="text-xs leading-relaxed max-w-sm" style="color: var(--t-muted);">
                {{ \Illuminate\Support\Str::limit(strip_tags((string) ($vendor->description ?? 'Independent design house publishing seasonal silhouettes through K71 Marketplace.')), 140) }}
            </p>
        </div>
        <div class="md:col-span-4 space-y-2 text-xs font-mono uppercase tracking-[0.18em]">
            <p class="text-[10px]" style="color: var(--t-muted);">Index</p>
            <a href="{{ $storeHomeUrl }}" class="block hover:underline">Maison Home</a>
            <a href="{{ $storeCollectionUrl }}" class="block hover:underline">Full Archive</a>
            <a href="{{ route('cart.index') }}" data-k71-open="k71-cart-drawer" class="block hover:underline">Shopping Bag</a>
        </div>
        <div class="md:col-span-3 space-y-2 text-xs font-mono uppercase tracking-[0.18em]">
            <p class="text-[10px]" style="color: var(--t-muted);">Location</p>
            <p>{{ $vendor->city ?? 'Studio Flagship' }}</p>
            <p class="text-[10px] opacity-65">Noir Atelier · 01</p>
        </div>
    </div>
    <div class="max-w-7xl mx-auto pt-6 flex flex-wrap justify-between gap-3 text-[10px] font-mono uppercase tracking-[0.2em]" style="color: var(--t-muted);">
        <span>{{ $storeName }} · K71 Verified Merchant</span>
        <span>© {{ date('Y') }}</span>
    </div>
</footer>
