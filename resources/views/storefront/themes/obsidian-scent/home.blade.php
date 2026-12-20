@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('obsidian-scent', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Obsidian Scent');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
    $cats = collect($catalog)->pluck('category')->filter()->unique()->take(6)->values()->all();
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/obsidian-scent/css/obsidian-scent.css') }}?v=2">
<div class="t-obsidian-scent" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="flacon"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header os-hdr">
            <a href="{{ $storeUrl }}" class="os-brand">{{ $brandName }}</a>
            <button type="button" class="os-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag (<span data-k3d-bag>{{ $bagCount }}</span>)</button>
        </header>
        <section class="os-hero">
            <span class="os-side">Extrait de Parfum · Paris</span>
            <h1 class="os-h1">{{ $s['hero_headline'] }}</h1>
            <a href="#k3d-catalog" class="os-bag" style="font-size:12px;">{{ $s['hero_cta'] }}</a>
        </section>
        <div style="max-width:1180px;margin:0 auto;padding:0 24px;display:flex;justify-content:flex-end;">
            <input type="search" id="k3d-search" style="background:transparent;border:0;border-bottom:1px solid var(--k-line);color:#fff;padding:8px 4px;font-size:12px;min-width:200px;" placeholder="Find a fragrance…" aria-label="Search">
        </div>
        <section class="os-gallery" id="k3d-catalog">
            @foreach($catalog as $item)
                <article class="os-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="os-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ substr($item['title'],0,1) }}@endif</a>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;">
                        <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:26px;">{{ $item['title'] }}</a>
                        <span style="font-size:13px;color:var(--k-accent);">{{ $item['price_formatted'] }}</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
                        <span style="font-size:10px;letter-spacing:.2em;text-transform:uppercase;color:var(--k-muted);">{{ $item['category'] }}</span>
                        <button type="button" class="os-bag" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">Acquire</button>
                    </div>
                </article>
            @endforeach
        </section>
        <section class="os-pyramid">
            <div class="os-tier"><span style="color:var(--k-accent);">Top Notes</span><span style="color:var(--k-muted);">Bergamot · Black Pepper</span></div>
            <div class="os-tier"><span style="color:var(--k-accent);">Heart Notes</span><span style="color:var(--k-muted);">Orris · Smoked Iris</span></div>
            <div class="os-tier"><span style="color:var(--k-accent);">Base Notes</span><span style="color:var(--k-muted);">Labdanum · Dark Oud</span></div>
        </section>
        <footer class="os-footer">© {{ date('Y') }} {{ $brandName }} · Haute Parfumerie</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>