@php
    $storeName = $storeName ?? ($vendor->shop_name ?? 'Oscuro Atelier');
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeHomeUrl = $storeHomeUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=home') : ($vendor->storefront_url . (!empty($isPreview) ? '?preview=1' : '')));
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);

    $cats = ($vendorCategories ?? collect())->values();
    $items = $products ?? collect();
    $totalItems = method_exists($items, 'total') ? $items->total() : $items->count();
    $activeCatSlug = $activeCategorySlug ?? request('category');
    $activeCatObj = $cats->firstWhere('slug', $activeCatSlug);
    $activeSort = request('sort', 'newest');
    $searchTerm = trim((string) request('search', ''));
    $colHeading = $activeCatObj?->name ?? 'Complete Archive';
@endphp

<section data-k71-collection="oscuro-atelier-archive" data-bespoke-collection="oscuro-atelier-archive"
         class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-10 py-8 sm:py-12 space-y-10">

    {{-- Custom Dark Collection Opener --}}
    <div class="oa-edge-panel oa-edge-panel-cyan p-6 sm:p-10 lg:p-12 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="space-y-3 max-w-2xl" data-oa-text-reveal>
            <nav class="text-[10px] font-mono uppercase tracking-[0.24em] flex flex-wrap items-center gap-2" style="color: var(--oa-grey);" aria-label="Collection breadcrumb">
                <a href="{{ $storeHomeUrl }}" class="hover:text-white transition">{{ $storeName }}</a>
                <span>/</span>
                <span style="color: var(--oa-cyan);">Archive</span>
                @if($activeCatObj)
                    <span>/</span>
                    <span style="color: var(--oa-red);">{{ $activeCatObj->name }}</span>
                @endif
            </nav>

            <h1 class="oa-display-title text-4xl sm:text-6xl lg:text-7xl uppercase" style="color: var(--oa-ivory);">
                {{ $colHeading }}
            </h1>

            <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--oa-grey);">
                Browse available silhouettes curated by {{ $storeName }}. Filter by department, sort by release or pricing, or inspect tailoring specifications per garment.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-xs font-mono shrink-0">
            <span class="px-3.5 py-2 rounded-full border" style="border-color: rgba(243, 239, 230, 0.14); color: var(--oa-ivory);">
                <span class="oa-cyan-dot mr-2" aria-hidden="true"></span>{{ $totalItems }} {{ \Illuminate\Support\Str::plural('Garment', $totalItems) }}
            </span>

            <div class="hidden sm:inline-flex items-center p-1 rounded-full border" style="background-color: var(--oa-black); border-color: rgba(243, 239, 230, 0.14);" role="group" aria-label="Grid density">
                <button type="button" data-k71-grid-cols="2" class="px-3 py-1 rounded-full text-[11px] font-mono cursor-pointer transition" style="color: var(--oa-grey);">2 Col</button>
                <button type="button" data-k71-grid-cols="3" class="px-3 py-1 rounded-full text-[11px] font-mono cursor-pointer transition" style="background-color: var(--oa-red); color: #ffffff;">3 Col</button>
            </div>
        </div>
    </div>

    {{-- Backend-Wired Categories, Search & Sort Controls --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 py-4 border-y" style="border-color: rgba(243, 239, 230, 0.12);">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $storeCollectionUrl }}"
               class="px-3.5 py-1.5 rounded-full border text-[11px] font-mono uppercase tracking-wider transition"
               style="{{ empty($activeCatSlug) ? 'background-color: var(--oa-ivory); color: var(--oa-black); border-color: var(--oa-ivory);' : 'border-color: rgba(243,239,230,0.16); color: var(--oa-grey);' }}">
                All
            </a>
            @foreach($cats as $cat)
                <a href="{{ $catUrl($cat) }}"
                   class="px-3.5 py-1.5 rounded-full border text-[11px] font-mono uppercase tracking-wider transition"
                   style="{{ $activeCatSlug === $cat->slug ? 'background-color: var(--oa-red); color: #ffffff; border-color: var(--oa-red);' : 'border-color: rgba(243,239,230,0.16); color: var(--oa-grey);' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ $storeCollectionUrl }}" class="flex flex-wrap items-center gap-2.5">
            @if(!empty($isCataloguePreview))
                <input type="hidden" name="page" value="collection">
            @endif
            @if($activeCatSlug)
                <input type="hidden" name="category" value="{{ $activeCatSlug }}">
            @endif
            <label for="oa-collection-search" class="sr-only">Search pieces</label>
            <input id="oa-collection-search" type="search" name="search" value="{{ $searchTerm }}"
                   placeholder="Search pieces..."
                   class="min-h-[40px] px-3.5 py-1.5 rounded-full border text-xs bg-transparent w-full sm:w-48 focus:border-cyan-400"
                   style="border-color: rgba(243, 239, 230, 0.18); color: var(--oa-ivory); background-color: var(--oa-navy);">

            <label for="oa-collection-sort" class="sr-only">Sort order</label>
            <select id="oa-collection-sort" name="sort" onchange="this.form.submit()"
                    class="min-h-[40px] px-3.5 py-1.5 rounded-full border text-xs cursor-pointer"
                    style="border-color: rgba(243, 239, 230, 0.18); color: var(--oa-ivory); background-color: var(--oa-navy);">
                <option value="newest" {{ $activeSort === 'newest' ? 'selected' : '' }}>Newest First</option>
                <option value="price_low" {{ $activeSort === 'price_low' ? 'selected' : '' }}>Price: Low → High</option>
                <option value="price_high" {{ $activeSort === 'price_high' ? 'selected' : '' }}>Price: High → Low</option>
            </select>

            <button type="submit" class="oa-btn-ghost !min-h-[40px] !py-1.5 !px-4 cursor-pointer">Apply</button>
        </form>
    </div>

    {{-- Gallery Grid --}}
    @if($items->isNotEmpty())
        <div id="k71-collection-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-7">
            @foreach($items as $idx => $product)
                @include('storefront.themes.bespoke.oscuro-atelier.card', ['product' => $product, 'cardIndex' => $idx + 1])
            @endforeach
        </div>
    @else
        <div class="oa-edge-panel p-12 text-center space-y-4">
            <p class="text-[11px] font-mono uppercase tracking-[0.24em]" style="color: var(--oa-red);">Zero Matches</p>
            <h2 class="oa-display-title text-2xl sm:text-4xl" style="color: var(--oa-ivory);">No pieces matched your filter</h2>
            <p class="text-xs sm:text-sm max-w-md mx-auto" style="color: var(--oa-grey);">
                Clear active search or department selections to inspect all available {{ $storeName }} garments.
            </p>
            <div class="pt-2">
                <a href="{{ $storeCollectionUrl }}" class="oa-btn-ivory">Reset Archive Filter →</a>
            </div>
        </div>
    @endif

    @if(method_exists($items, 'hasPages') && $items->hasPages())
        <div class="pt-6 border-t" style="border-color: rgba(243, 239, 230, 0.12);">
            {{ $items->links() }}
        </div>
    @elseif(method_exists($items, 'links') && trim((string) $items->links()) !== '')
        <div class="pt-6 border-t" style="border-color: rgba(243, 239, 230, 0.12);">
            {{ $items->links() }}
        </div>
    @endif
</section>
