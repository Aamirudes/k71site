@php
    $frameBase = $previewFrameBaseUrl ?? null;
    $frameGlue = ($frameBase && str_contains($frameBase, '?')) ? '&' : '?';
    $storeCollectionUrl = $storeCollectionUrl ?? ($frameBase ? ($frameBase . $frameGlue . 'page=collection') : route('storefront.collection', ['slug' => $vendor->slug]) . (!empty($isPreview) ? '?preview=1' : ''));
    $catUrl = fn ($cat) => $storeCollectionUrl . (str_contains($storeCollectionUrl, '?') ? '&' : '?') . 'category=' . urlencode($cat->slug);
    $cats = ($vendorCategories ?? collect())->values();
    $items = $products ?? collect();
    $activeCatSlug = $activeCategorySlug ?? request('category');
    $activeCatObj = $cats->firstWhere('slug', $activeCatSlug);
@endphp

<section data-k71-collection="noir-atelier-editorial" data-bespoke-collection="noir-atelier-editorial" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 py-10 sm:py-16 space-y-10 pb-24 lg:pb-16">
    {{-- Couture Collection Header + Native Collapsible Refine Drawer (Zero FOUC) --}}
    <header class="border-b pb-6 space-y-6" style="border-color: var(--t-border);">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <p class="text-[10px] font-mono uppercase tracking-[0.28em]" style="color: var(--t-accent);">Maison Collection Index</p>
                <h1 class="k71-heading text-4xl sm:text-6xl leading-[0.96] mt-1" style="color: var(--t-text);">
                    {{ $activeCatObj?->name ?? 'Complete Runway' }}
                </h1>
            </div>
            <p class="text-xs font-mono uppercase tracking-[0.2em]" style="color: var(--t-muted);">
                {{ $items->count() }} {{ \Illuminate\Support\Str::plural('Silhouette', $items->count()) }}
            </p>
        </div>

        <details class="border-t pt-4" style="border-color: var(--t-border);">
            <summary class="flex items-center justify-between cursor-pointer list-none text-xs font-mono uppercase tracking-[0.22em] select-none" style="color: var(--t-text);">
                <span>Filter &amp; Refine Index +</span>
                <span style="color: var(--t-muted);">{{ $activeCatObj?->name ?? 'All Categories' }}</span>
            </summary>
            <div class="pt-5 grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                <div class="lg:col-span-7 flex flex-wrap gap-2">
                    <a href="{{ $storeCollectionUrl }}" class="px-3 py-1.5 border text-xs font-mono uppercase"
                       style="{{ empty($activeCatSlug) ? 'background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);' : 'border-color: var(--t-border); color: var(--t-text);' }}">All</a>
                    @foreach($cats as $cat)
                        <a href="{{ $catUrl($cat) }}" class="px-3 py-1.5 border text-xs font-mono uppercase"
                           style="{{ $activeCatSlug === $cat->slug ? 'background-color: var(--t-text); color: var(--t-bg); border-color: var(--t-text);' : 'border-color: var(--t-border); color: var(--t-text);' }}">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>
                <form method="GET" action="{{ $storeCollectionUrl }}" class="lg:col-span-5 flex gap-2">
                    @if($activeCatSlug)<input type="hidden" name="category" value="{{ $activeCatSlug }}">@endif
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search pieces..."
                           class="flex-1 px-3 py-2 border text-xs bg-transparent" style="border-color: var(--t-border); color: var(--t-text);">
                    <select name="sort" onchange="this.form.submit()" class="px-3 py-2 border text-xs bg-transparent" style="border-color: var(--t-border); color: var(--t-text);">
                        <option value="newest" {{ request('sort', 'newest') === 'newest' ? 'selected' : '' }}>Latest</option>
                        <option value="price_low" {{ request('sort') === 'price_low' ? 'selected' : '' }}>Price: Low → High</option>
                        <option value="price_high" {{ request('sort') === 'price_high' ? 'selected' : '' }}>Price: High → Low</option>
                    </select>
                </form>
            </div>
        </details>
    </header>

    @if($items->isEmpty())
        <div class="p-12 border text-center text-sm" style="border-color: var(--t-border); color: var(--t-muted);">
            No matching pieces found in this collection.
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-12" data-k71-stagger-reveal>
            @foreach($items as $product)
                @include('storefront.themes.bespoke.noir-atelier.card', ['product' => $product])
            @endforeach
        </div>
        @if(method_exists($items, 'links'))
            <div class="pt-6 border-t" style="border-color: var(--t-border);">{{ $items->links() }}</div>
        @endif
    @endif
</section>
