@php
    // Flatten ordered look pieces so the looping vertical desktop rail tracks cumulative offsets smoothly
    $flatCards = [];
    $lookStartOffsets = [];
    foreach ($odLooks as $lIdx => $look) {
        $lookStartOffsets[$lIdx] = count($flatCards);
        foreach ($look['products'] ?? [] as $prod) {
            $flatCards[] = [
                'look_index' => $lIdx,
                'product' => $prod,
            ];
        }
    }
    $loopCount = max(1, count($flatCards));
    $showPrices = !empty($odSettings['show_prices']);
    $showWishlist = !empty($odSettings['show_wishlist']);
@endphp

<!-- Desktop Left Vertical Looping Product Rail -->
<aside class="od-rail-desktop" aria-label="Look Product Pieces">
    <div class="od-rail-track"
         data-od-rail-track
         data-loop-count="{{ $loopCount }}"
         data-look-offsets='@json($lookStartOffsets)'>
        @for($pass = 0; $pass < 2; $pass++)
            @foreach($flatCards as $entry)
                @php $p = $entry['product']; @endphp
                <article class="od-dcard" data-prod-id="{{ $p['id'] }}">
                    <a href="{{ $p['url'] ?? '#' }}" class="od-dcard-photo" title="{{ $p['title'] }}">
                        <img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy" />
                    </a>
                    <div class="od-dcard-foot">
                        <div class="od-dcard-text">
                            <div class="od-dcard-title" title="{{ $p['title'] }}">{{ $p['title'] }}</div>
                            @if($showPrices)
                                <div class="od-dcard-price">{{ $p['price_formatted'] }}</div>
                            @endif
                        </div>
                        <div class="od-dcard-btns">
                            <button type="button"
                                    class="od-dcard-btn"
                                    data-od-add="{{ $p['id'] }}"
                                    aria-label="Add {{ $p['title'] }} to bag"
                                    title="Add to bag">+</button>
                            @if($showWishlist)
                                <button type="button"
                                        class="od-dcard-btn"
                                        data-od-wish="{{ $p['id'] }}"
                                        aria-label="Save {{ $p['title'] }} to wishlist"
                                        aria-pressed="false"
                                        title="Save">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                        <path d="M12 21s-6.8-4.35-9.2-8.2C.9 9.7 2.5 5.5 6.4 5.1c2-.2 3.8.8 5.6 2.8 1.8-2 3.6-3 5.6-2.8 3.9.4 5.5 4.6 3.6 7.7C18.8 16.65 12 21 12 21z" />
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        @endfor
    </div>
</aside>

<!-- Mobile Bottom Horizontal Synced Product Strip -->
<section class="od-rail-mobile" data-od-mobile-rail aria-label="Look Pieces">
    @foreach($odLooks as $lIdx => $look)
        @foreach($look['products'] ?? [] as $pIdx => $p)
            <article class="od-mcard"
                     data-prod-id="{{ $p['id'] }}"
                     @if($pIdx === 0) data-mobile-look="{{ $lIdx }}" @endif>
                <a href="{{ $p['url'] ?? '#' }}" class="od-mcard-thumb">
                    <img src="{{ $p['image'] }}" alt="{{ $p['title'] }}" loading="lazy" />
                </a>
                <div class="od-mcard-meta">
                    <div>
                        <div style="font-size:7.5px;letter-spacing:0.18em;color:var(--od-accent);text-transform:uppercase;">{{ $look['code'] }}</div>
                        <div class="od-mcard-title">{{ $p['title'] }}</div>
                        @if($showPrices)
                            <div class="od-mcard-price">{{ $p['price_formatted'] }}</div>
                        @endif
                    </div>
                    <div class="od-mcard-actions">
                        <button type="button"
                                class="od-icon-btn"
                                data-od-add="{{ $p['id'] }}"
                                aria-label="Add {{ $p['title'] }} to bag">+</button>
                        @if($showWishlist)
                            <button type="button"
                                    class="od-icon-btn"
                                    data-od-wish="{{ $p['id'] }}"
                                    aria-label="Wishlist {{ $p['title'] }}"
                                    aria-pressed="false">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M12 21s-6.8-4.35-9.2-8.2C.9 9.7 2.5 5.5 6.4 5.1c2-.2 3.8.8 5.6 2.8 1.8-2 3.6-3 5.6-2.8 3.9.4 5.5 4.6 3.6 7.7C18.8 16.65 12 21 12 21z" />
                                </svg>
                            </button>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    @endforeach
</section>
