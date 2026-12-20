@php
    $ptService = app(\App\Services\Storefront\Themes\PatikeThemeService::class);
    $ptPayload = $ptService->buildPayload($vendor ?? null, $config ?? [], collect([$product]), null, false);
    $s = $ptPayload['settings'];
    $brandName = $vendor?->store_name ?: ($vendor?->name ?: 'Patike');
    $storeUrl = $vendor ? route('storefront.show', ['slug' => $vendor->slug]) : '/';
    $monogram = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $brandName) ?: 'P', 0, 1));
    $imgs = $product->images?->map(fn ($i) => (str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')) ? $i->path : asset('storage/' . ltrim($i->path, '/')))->values()->all() ?? [];
    $variants = $product->variants ?? collect();
    $firstVariant = $variants->firstWhere('stock', '>', 0) ?: $variants->first();
    $effectivePaise = (int) (($firstVariant && $firstVariant->price_override > 0) ? $firstVariant->price_override : $product->base_price);
    $bagCount = auth()->check()
        ? (int) \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity')
        : (int) collect(session('guest_cart', []))->sum('quantity');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500;1,600&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/patike/css/patike.css') }}?v=1">

<div class="pt-root"
     style="--pt-bezel: {{ $s['bezel_color'] }}; --pt-amber: {{ $s['accent_amber'] }}; --pt-navy: {{ $s['navy_color'] }};"
     data-csrf="{{ csrf_token() }}"
     data-cart-url="{{ route('cart.add') }}">

    <header class="pt-pill-nav">
        <a href="{{ $storeUrl }}" class="pt-monogram">{{ $monogram }}<span style="font-size:14px;font-style:normal;letter-spacing:.18em;margin-left:8px;font-family:var(--pt-body);">{{ strtoupper(\Illuminate\Support\Str::limit($brandName, 14, '')) }}</span></a>
        <div class="pt-nav-actions">
            <button type="button" class="pt-bag-btn"
                    onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }"
                    aria-label="Open Bag">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 7h12l1 13H5L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                <span class="pt-bag-count" data-pt-bag-count>{{ $bagCount }}</span>
            </button>
        </div>
    </header>

    <div class="pt-shell">
        <main class="pt-pdp">
            <div style="font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#6C6963;margin-bottom:24px;">
                <a href="{{ $storeUrl }}">← Collection</a> / {{ $product->title }}
            </div>

            <div class="pt-pdp-grid">
                <div class="pt-pdp-img">
                    @if(!empty($imgs[0]))
                        <img src="{{ $imgs[0] }}" alt="{{ $product->title }}">
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-family:var(--pt-display);font-style:italic;font-size:64px;color:rgba(28,26,23,.25);">{{ $monogram }}</div>
                    @endif
                </div>

                <div class="pt-pdp-buy">
                    <div class="pt-card-cat">{{ $product->category?->name ?? 'Atelier Piece' }}</div>
                    <h1>{{ $product->title }}</h1>
                    <div class="pt-pdp-price" id="pt-pdp-price">₹{{ number_format($effectivePaise / 100, 0) }}</div>

                    @if($variants->isNotEmpty())
                        <div class="pt-pdp-variants">
                            @foreach($variants as $v)
                                @php
                                    $vLabel = collect([$v->size, $v->color, $v->title])->filter()->unique()->implode(' / ') ?: 'Standard';
                                    $vPrice = (int) (($v->price_override > 0) ? $v->price_override : $product->base_price);
                                @endphp
                                <button type="button"
                                        class="pt-pdp-vbtn {{ $firstVariant && $firstVariant->id === $v->id ? 'is-on' : '' }}"
                                        data-pt-variant="{{ $v->id }}"
                                        data-price="₹{{ number_format($vPrice / 100, 0) }}">
                                    {{ $vLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <button type="button" id="pt-pdp-atc" class="pt-hero-pill-cta" style="width:100%;justify-content:center;"
                            data-pt-atc data-demo="0" data-product-id="{{ $product->id }}" data-variant-id="{{ $firstVariant?->id ?? '' }}">
                        Add to Bag →
                    </button>

                    <div style="margin-top:28px;padding-top:20px;border-top:1px solid #E8E3DC;font-size:14px;line-height:1.7;color:#4a4640;">
                        {!! nl2br(e($product->description ?: 'Crafted in small batches with restrained Swiss finishing and tactile natural materials.')) !!}
                    </div>
                </div>
            </div>
        </main>

        <footer class="pt-footer">
            <div class="pt-footer-mark">{{ $monogram }}</div>
            <div class="pt-footer-copy">© {{ date('Y') }} {{ $brandName }}</div>
        </footer>
    </div>

    <div class="pt-toast" id="pt-toast" role="status" aria-live="polite"></div>
</div>

<script src="{{ asset('themes/patike/js/patike.js') }}?v=1" defer></script>
