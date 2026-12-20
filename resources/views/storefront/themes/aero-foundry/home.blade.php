@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('aero-foundry', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Aero Foundry');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $second = $catalog[1] ?? null;
    $third = $catalog[2] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
    $cats = collect($catalog)->pluck('category')->filter()->unique()->take(6)->values()->all();
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/aero-foundry/css/aero-foundry.css') }}?v=2">
<div class="t-aero-foundry" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="rotor"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="dark"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <div class="af-hdr-wrap">
            <header class="k3d-header af-hdr">
                <a href="{{ $storeUrl }}" class="af-brand">{{ $brandName }}</a>
                <input type="search" id="k3d-search" style="background:#0D1117;border:1px solid var(--k-line);color:#fff;border-radius:999px;padding:7px 14px;font-size:12px;max-width:210px;width:40%;" placeholder="Search modules…" aria-label="Search">
                <button type="button" class="af-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">Bag · <span data-k3d-bag>{{ $bagCount }}</span></button>
            </header>
        </div>
        <section class="af-bento">
            <div class="af-tile af-tile-main">
                <div>
                    <span style="font-size:11px;color:var(--k-accent);letter-spacing:.2em;text-transform:uppercase;font-weight:700;">{{ $s['eyebrow'] }}</span>
                    <h1 class="af-h1">{{ $s['hero_headline'] }}</h1>
                    <p style="max-width:460px;color:var(--k-muted);font-size:15px;line-height:1.7;">{{ $s['hero_subtitle'] }}</p>
                </div>
                <a href="#k3d-catalog" class="af-cta">{{ $s['hero_cta'] }} →</a>
            </div>
            <div class="af-tile" style="padding:0;overflow:hidden;min-height:200px;position:relative;">
                @if(!empty($heroImg))<img src="{{ $heroImg }}" alt="{{ $lead['title'] ?? $brandName }}" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0;">@endif
            </div>
            <div class="af-tile" style="display:flex;justify-content:space-between;align-items:center;">
                <div><div style="font-size:11px;color:var(--k-muted);text-transform:uppercase;">Precision Series</div><div style="font-family:var(--k-hfont);font-size:28px;font-weight:700;color:var(--k-accent);">{{ count($catalog) }} Modules</div></div>
                <a href="#k3d-catalog" class="af-atc">View Grid →</a>
            </div>
        </section>
        <section class="af-list-sec" id="k3d-catalog">
            <div class="af-list">
                @foreach($catalog as $item)
                    <article class="af-hcard" data-k3d-card data-title="{{ $item['title'] }}">
                        <a href="{{ $item['url'] }}" class="af-hcard-img">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ substr($item['title'],0,1) }}@endif</a>
                        <div class="af-hcard-body">
                            <span style="font-size:10px;color:var(--k-accent);letter-spacing:.14em;text-transform:uppercase;font-weight:700;">{{ $item['category'] }}</span>
                            <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:20px;font-weight:700;">{{ $item['title'] }}</a>
                            <div style="font-size:15px;font-weight:700;">{{ $item['price_formatted'] }}</div>
                            <button type="button" class="af-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}" @if(!$item['in_stock']) disabled @endif>{{ $item['in_stock']?'Add Module':'Sold Out' }}</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
        <footer class="af-footer">© {{ date('Y') }} {{ $brandName }} · Precision Aero Engineering</footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>