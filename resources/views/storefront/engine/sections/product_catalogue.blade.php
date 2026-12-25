@php
    $cols = max(2, min(4, (int) ($set['columns'] ?? 3)));
    $ratio = match ($set['card_ratio'] ?? 'portrait') {
        'square' => '1/1',
        'oval' => '3/4',
        'landscape' => '4/3',
        default => '4/5',
    };
    $isOval = ($set['card_ratio'] ?? '') === 'oval';
    $limit = max(3, min(24, (int) ($set['max_items'] ?? 12)));
    $cid = 'cat_' . preg_replace('/[^a-z0-9]/i', '', $sec['id']);

    $realItems = $products->take($limit);
    $demoItems = $realItems->isEmpty() && $forceDemo ? collect([
        ['id' => 'demo-1', 'title' => ($theme->name ?? 'Studio') . ' Signature Edition', 'cat' => 'Featured', 'price' => 4299, 'image' => '', 'url' => '#collection', 'variants' => [['id' => null, 'name' => 'Standard', 'price' => 4299, 'stock' => 10]]],
        ['id' => 'demo-2', 'title' => 'Archive Silhouette No. 02', 'cat' => 'New Arrival', 'price' => 3850, 'image' => '', 'url' => '#collection', 'variants' => [['id' => null, 'name' => 'Medium', 'price' => 3850, 'stock' => 8]]],
        ['id' => 'demo-3', 'title' => 'Minimalist Capsule Piece', 'cat' => 'Core Drop', 'price' => 5100, 'image' => '', 'url' => '#collection', 'variants' => [['id' => null, 'name' => 'Large', 'price' => 5100, 'stock' => 5]]],
    ]) : collect();
@endphp

<section id="collection" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:end;gap:20px;margin-bottom:32px;">
            <div>
                <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'COLLECTION' }}</span>
                <h2 style="font-size:clamp(28px,3.8vw,46px);" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Featured Editions' }}</h2>
            </div>

            @if(!empty($set['show_search']))
                <input type="search"
                       placeholder="Search products..."
                       oninput="window['{{ $cid }}Filter'](this.value, null)"
                       style="min-width:240px;padding:10px 16px;border-radius:var(--k71-btn-radius);border:1px solid var(--k71-border);background:var(--k71-surface);color:var(--k71-ink);font-size:13px;">
            @endif
        </div>

        @if(!empty($set['show_category_filter']) && $vendorCategories->isNotEmpty())
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:28px;">
                <button type="button" onclick="window['{{ $cid }}Filter'](null, 'all', this)" class="{{ $cid }}-tab k71-btn k71-btn-primary" style="padding:8px 16px;font-size:12px;">All</button>
                @foreach($vendorCategories as $vc)
                    <button type="button" onclick="window['{{ $cid }}Filter'](null, '{{ e($vc->slug) }}', this)" class="{{ $cid }}-tab k71-btn k71-btn-ghost" style="padding:8px 16px;font-size:12px;">{{ $vc->name }}</button>
                @endforeach
            </div>
        @endif

        @if($realItems->isNotEmpty())
            <div id="{{ $cid }}-grid" class="k71-grid-responsive" style="display:grid;grid-template-columns:repeat({{ $cols }},minmax(0,1fr));gap:24px;">
                @foreach($realItems as $product)
                    @php
                        $img = $product->images->first()?->image_path ? asset('storage/' . ltrim($product->images->first()->image_path, '/')) : '';
                        $pUrl = $vendor ? route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $product->slug]) : '#';
                        $baseInr = round(($product->base_price ?? 0) / 100, 2);
                        $variants = $product->variants ?? collect();
                        $inStock = $variants->isNotEmpty() ? $variants->sum('stock_quantity') > 0 : ((int) ($product->stock_quantity ?? 1) > 0);
                    @endphp
                    <article class="k71-card {{ $cid }}-item"
                             data-title="{{ strtolower($product->title) }}"
                             data-cat="{{ strtolower($product->category?->slug ?? 'all') }}"
                             style="padding:14px;display:flex;flex-direction:column;">
                        <a href="{{ $pUrl }}" class="k71-media-frame" style="aspect-ratio:{{ $ratio }};{{ $isOval ? 'border-radius:50% / 44%;' : '' }}display:block;">
                            @if($img)
                                <img src="{{ $img }}" alt="{{ $product->title }}">
                            @else
                                <div style="width:100%;height:100%;display:grid;place-items:center;font-family:var(--k71-font-h);font-size:18px;opacity:.3;">{{ strtoupper(substr($product->title, 0, 2)) }}</div>
                            @endif
                        </a>

                        <div style="padding:14px 4px 4px;flex:1;display:flex;flex-direction:column;">
                            <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;">
                                <span style="font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--k71-muted);">{{ $product->category?->name ?: 'Collection' }}</span>
                                <span style="font-size:10px;font-weight:700;color:{{ $inStock ? '#16a34a' : '#dc2626' }};">{{ $inStock ? 'IN STOCK' : 'OUT OF STOCK' }}</span>
                            </div>

                            <a href="{{ $pUrl }}" style="font-family:var(--k71-font-h);font-size:18px;font-weight:700;margin-top:6px;display:block;">{{ $product->title }}</a>

                            @if(!empty($set['show_variants']) && $variants->isNotEmpty())
                                <select id="{{ $cid }}-var-{{ $product->id }}"
                                        onchange="const opt=this.options[this.selectedIndex];const pr=document.getElementById('{{ $cid }}-pr-{{ $product->id }}');if(pr&&opt.dataset.price)pr.textContent='₹'+opt.dataset.price;"
                                        style="margin-top:10px;padding:8px 10px;border-radius:var(--k71-radius);border:1px solid var(--k71-border);background:var(--k71-bg);color:var(--k71-ink);font-size:12px;">
                                    @foreach($variants as $var)
                                        @php $vInr = $var->effective_price > 0 ? $var->effective_price : $baseInr; @endphp
                                        <option value="{{ $var->id }}" data-price="{{ number_format($vInr, 2) }}">
                                            {{ $var->title }} — ₹{{ number_format($vInr, 0) }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif

                            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:auto;padding-top:14px;">
                                @if(!empty($set['show_prices']))
                                    <strong id="{{ $cid }}-pr-{{ $product->id }}" style="font-family:var(--k71-font-h);font-size:17px;">₹{{ number_format($baseInr, 2) }}</strong>
                                @endif

                                @if(!empty($set['show_quick_add']))
                                    <button type="button"
                                            onclick="const sel=document.getElementById('{{ $cid }}-var-{{ $product->id }}');window.k71Engine.addToCart({{ $product->id }}, sel ? sel.value : null)"
                                            class="k71-btn k71-btn-primary"
                                            style="padding:9px 16px;font-size:12px;">
                                        Add to Bag
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @elseif($demoItems->isNotEmpty())
            <div class="k71-grid-responsive" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;">
                @foreach($demoItems as $idx => $d)
                    <article class="k71-card" style="padding:14px;">
                        <div class="k71-media-frame" style="aspect-ratio:{{ $ratio }};{{ $isOval ? 'border-radius:50% / 44%;' : '' }}display:grid;place-items:center;">
                            <span style="font-family:var(--k71-font-h);font-size:22px;font-weight:800;opacity:.25;">DEMO ITEM 0{{ $idx + 1 }}</span>
                        </div>
                        <div style="padding:14px 4px 4px;">
                            <span style="font-size:10px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--k71-muted);">{{ $d['cat'] }} · SAMPLE</span>
                            <div style="font-family:var(--k71-font-h);font-size:18px;font-weight:700;margin-top:6px;">{{ $d['title'] }}</div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;">
                                @if(!empty($set['show_prices']))
                                    <strong style="font-family:var(--k71-font-h);font-size:17px;">₹{{ number_format($d['price'], 2) }}</strong>
                                @endif
                                @if(!empty($set['show_quick_add']))
                                    <button type="button" onclick="window.k71Engine.addToCart('{{ $d['id'] }}')" class="k71-btn k71-btn-primary" style="padding:9px 16px;font-size:12px;">Preview Bag</button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="k71-card" style="padding:40px;text-align:center;">
                <p style="font-size:15px;color:var(--k71-muted);">Products added in the Vendor Product Manager will appear here automatically.</p>
            </div>
        @endif
    </div>

    <script>
    (() => {
        let qStr = '', qCat = 'all';
        window['{{ $cid }}Filter'] = function(query, cat, btnEl) {
            if (query !== null) qStr = query.toLowerCase().trim();
            if (cat !== null) {
                qCat = cat.toLowerCase();
                document.querySelectorAll('.{{ $cid }}-tab').forEach(b => {
                    b.classList.remove('k71-btn-primary');
                    b.classList.add('k71-btn-ghost');
                });
                if (btnEl) { btnEl.classList.remove('k71-btn-ghost'); btnEl.classList.add('k71-btn-primary'); }
            }
            document.querySelectorAll('.{{ $cid }}-item').forEach(card => {
                const matchQ = !qStr || (card.dataset.title || '').includes(qStr);
                const matchC = qCat === 'all' || (card.dataset.cat || '') === qCat;
                card.style.display = (matchQ && matchC) ? 'flex' : 'none';
            });
        };
    })();
    </script>
</section>
