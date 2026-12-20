@php
    $svc = app(\App\Services\Storefront\Themes\StudioShowcaseThemeService::class);
    $pl = $svc->buildPayload('brutalist-loft', $vendor ?? null, $config ?? [], $products ?? null, $vendorCategories ?? null, $forceDemo ?? false);
    $s = $pl['settings']; $t = $pl['tokens']; $catalog = $pl['catalog']; $m = $pl['manifest'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Brutalist Loft');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '#k3d-top';
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
    $lead = $catalog[0] ?? null;
    $heroImg = $s['hero_image'] ?: ($lead['image'] ?? '');
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=IBM+Plex+Mono:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/brutalist-loft/css/brutalist-loft.css') }}?v=2">
<div class="t-brutalist-loft" id="k3d-top"
     style="--k-accent: {{ $s['accent_color'] }};"
     data-k71-3d-scene="monoliths"
     data-k71-3d-accent="{{ $s['accent_color'] }}"
     data-k71-3d-mode="light"
     data-k71-3d-intensity="{{ $s['animation_intensity'] }}"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}"
     data-checkout-url="{{ route('checkout.index') }}">
    <div class="k3d-canvas" aria-hidden="true"><div class="k3d-canvas-bg"></div><div id="k3d-webgl"></div></div>    <div class="k3d-layer">
        <header class="k3d-header bl-hdr">
            <a href="{{ $storeUrl }}" class="bl-cell-hdr" style="font-family:var(--k-hfont);font-size:16px;">{{ $brandName }}</a>
            <div class="bl-search-cell"><input type="search" id="k3d-search" placeholder="FILTER OBJECTS…" aria-label="Search"></div>
            <button type="button" class="bl-bag" onclick="if(typeof window.openK71Cart==='function'){window.openK71Cart();}else{window.location.href='{{ route('cart.index') }}';}">BAG [{{ $bagCount }}]</button>
        </header>
        <section class="bl-poster">
            <div style="font-size:11px;font-weight:700;color:var(--k-accent);">ARCHITECTURAL EDITION · {{ strtoupper($s['eyebrow']) }}</div>
            <h1 class="bl-h1">{{ $s['hero_headline'] }}</h1>
        </section>
        <section class="bl-split">
            <div class="bl-terra">
                <p style="font-size:14px;line-height:1.7;margin:0;max-width:440px;">{{ $s['hero_subtitle'] }}</p>
                <a href="#k3d-catalog" style="display:inline-flex;align-self:flex-start;background:#1A1816;color:#EAE6DF;padding:13px 26px;font-size:12px;font-weight:700;text-transform:uppercase;">{{ $s['hero_cta'] }} →</a>
            </div>
            <div style="min-height:260px;background:transparent;overflow:hidden;">@if(!empty($heroImg))<img src="{{ $heroImg }}" style="width:100%;height:100%;object-fit:cover;" alt="{{ $brandName }}">@endif</div>
        </section>
        <section class="bl-grid" id="k3d-catalog">
            @foreach($catalog as $i => $item)
                <article class="bl-card" data-k3d-card data-title="{{ $item['title'] }}">
                    <a href="{{ $item['url'] }}" class="bl-media">@if(!empty($item['image']))<img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy">@else{{ sprintf('%02d',$i+1) }}@endif</a>
                    <div class="bl-cbody">
                        <div style="display:flex;justify-content:space-between;font-size:11px;font-weight:700;"><span style="color:var(--k-accent);">FIG. {{ sprintf('%02d',$i+1) }}</span><span>{{ strtoupper($item['category']) }}</span></div>
                        <a href="{{ $item['url'] }}" style="font-family:var(--k-hfont);font-size:20px;text-transform:uppercase;line-height:1.1;">{{ $item['title'] }}</a>
                        <div style="font-size:16px;font-weight:700;">{{ $item['price_formatted'] }}</div>
                        <button type="button" class="bl-atc" data-k3d-atc data-demo="{{ $item['is_demo']?'1':'0' }}" data-product-id="{{ $item['numeric_id']??'' }}" data-variant-id="{{ $item['variant_id']??'' }}">ACQUIRE</button>
                    </div>
                </article>
            @endforeach
        </section>
        <footer class="bl-footer"><div>© {{ date('Y') }} {{ strtoupper($brandName) }}</div><div style="text-align:right;border-right:0;">RAW CONCRETE &amp; STEEL</div></footer>
    </div>    <div class="k3d-toast" id="k71-3d-toast" role="status" aria-live="polite"></div>
</div>
<script defer src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script defer src="{{ asset('themes/shared/studio-3d-engine.js') }}?v=2"></script>