@php
    $colourways = is_array($set['colourways'] ?? null) && count($set['colourways']) ? $set['colourways'] : [
        ['name' => 'Ember', 'hex' => '#EC8961', 'bg_to' => '#FBCDAA', 'tag' => 'Signature Drop', 'price' => '4999', 'image_url' => ''],
        ['name' => 'Glacier', 'hex' => '#9AA8BD', 'bg_to' => '#E2E8F1', 'tag' => 'Cool Slate', 'price' => '4999', 'image_url' => ''],
        ['name' => 'Volt', 'hex' => '#C8F04A', 'bg_to' => '#2B2D2A', 'tag' => 'Track Neon', 'price' => '5299', 'image_url' => ''],
    ];
    $specs = is_array($set['specs'] ?? null) ? $set['specs'] : [];
    $firstProduct = $products->first();
    $cid = 'cw_' . preg_replace('/[^a-z0-9]/i', '', $sec['id']);
@endphp

<section id="colourways" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div class="k71-split-responsive" style="display:grid;grid-template-columns:1.1fr .9fr;gap:48px;align-items:center;">
            <div class="k71-card" id="{{ $cid }}-stage" style="padding:36px;background:radial-gradient(circle at 50% 45%, {{ $colourways[0]['bg_to'] ?? '#FBCDAA' }} 0%, {{ $colourways[0]['hex'] ?? '#EC8961' }} 90%);color:#141414;min-height:420px;display:flex;flex-direction:column;justify-content:space-between;transition:background .35s ease;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:11px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;background:rgba(255,255,255,.8);padding:6px 12px;border-radius:999px;" data-k71-editable="{{ $sec['id'] }}:category_badge">
                        {{ $set['category_badge'] ?? 'EDITION' }}
                    </span>
                    <strong id="{{ $cid }}-model" style="font-family:var(--k71-font-h);font-size:20px;">{{ $colourways[0]['tag'] ?? $colourways[0]['name'] }}</strong>
                </div>

                @php $stageImg = $colourways[0]['image_url'] ?: ($firstProduct?->images?->first()?->image_path ? asset('storage/' . ltrim($firstProduct->images->first()->image_path, '/')) : ''); @endphp
                <div style="padding-block:24px;text-align:center;">
                    @if($stageImg)
                        <img id="{{ $cid }}-img" src="{{ $stageImg }}" alt="{{ $colourways[0]['name'] }}" style="max-height:250px;width:auto;margin-inline:auto;object-fit:contain;filter:drop-shadow(0 24px 32px rgba(0,0,0,.28));transition:transform .35s ease;">
                    @else
                        <div style="height:200px;display:grid;place-items:center;font-family:var(--k71-font-h);font-size:48px;font-weight:900;opacity:.35;">EDITION</div>
                    @endif
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;background:rgba(255,255,255,.86);padding:12px 16px;border-radius:999px;">
                    <span id="{{ $cid }}-name" style="font-size:13px;font-weight:700;">Colourway: {{ $colourways[0]['name'] }}</span>
                    <span id="{{ $cid }}-price" style="font-family:var(--k71-font-h);font-size:18px;font-weight:800;">₹{{ $colourways[0]['price'] ?? '4999' }}</span>
                </div>
            </div>

            <div>
                <span class="k71-eyebrow">INTERACTIVE CONFIGURATOR</span>
                <h2 style="font-size:clamp(28px,3.8vw,46px);margin-bottom:14px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Signature Colourways' }}</h2>
                <p style="font-size:14px;color:var(--k71-muted);margin-bottom:24px;" data-k71-editable="{{ $sec['id'] }}:size_guide_note">{{ $set['size_guide_note'] ?? '' }}</p>

                <div style="font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:var(--k71-muted);margin-bottom:10px;">Select Colourway</div>
                <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:26px;">
                    @foreach($colourways as $idx => $cw)
                        <button type="button"
                                onclick="window['{{ $cid }}Pick']({{ $idx }})"
                                class="{{ $cid }}-pill"
                                data-idx="{{ $idx }}"
                                style="display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;border:{{ $idx === 0 ? '2px solid var(--k71-ink)' : '1px solid var(--k71-border)' }};font-size:12px;font-weight:700;">
                            <span style="width:14px;height:14px;border-radius:999px;background:{{ $cw['hex'] ?? '#111' }};border:1px solid rgba(0,0,0,.2);"></span>
                            {{ $cw['name'] ?? 'Color' }}
                        </button>
                    @endforeach
                </div>

                @if(!empty($specs))
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:26px;">
                        @foreach($specs as $sp)
                            <div style="padding:14px;border:1px solid var(--k71-border);border-radius:var(--k71-radius);">
                                <div style="font-size:13px;font-weight:700;">{{ $sp['title'] ?? '' }}</div>
                                <div style="font-size:12px;color:var(--k71-muted);margin-top:4px;">{{ $sp['subtitle'] ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                    @if($firstProduct)
                        <button type="button" onclick="window.k71Engine.addToCart({{ $firstProduct->id }})" class="k71-btn k71-btn-primary">
                            Add {{ $firstProduct->title }} to Bag
                        </button>
                    @else
                        <button type="button" onclick="window.k71Engine.addToCart('demo-shoe')" class="k71-btn k71-btn-primary">
                            Add Edition to Bag
                        </button>
                    @endif
                    @if((int)($set['free_shipping_threshold'] ?? 0) > 0)
                        <span style="font-size:12px;color:var(--k71-muted);font-weight:600;">
                            Free express shipping above ₹{{ number_format((int) $set['free_shipping_threshold']) }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
    (() => {
        const list = @json($colourways);
        window['{{ $cid }}Pick'] = function(idx) {
            const cw = list[idx]; if (!cw) return;
            const st = document.getElementById('{{ $cid }}-stage');
            const m = document.getElementById('{{ $cid }}-model');
            const n = document.getElementById('{{ $cid }}-name');
            const p = document.getElementById('{{ $cid }}-price');
            const img = document.getElementById('{{ $cid }}-img');
            if (st) st.style.background = `radial-gradient(circle at 50% 45%, ${cw.bg_to || '#FBCDAA'} 0%, ${cw.hex || '#EC8961'} 90%)`;
            if (m) m.textContent = cw.tag || cw.name;
            if (n) n.textContent = 'Colourway: ' + (cw.name || '');
            if (p) p.textContent = '₹' + (cw.price || '4999');
            if (img && cw.image_url) img.src = cw.image_url;
            document.querySelectorAll('.{{ $cid }}-pill').forEach(btn => {
                btn.style.border = Number(btn.dataset.idx) === idx ? '2px solid var(--k71-ink)' : '1px solid var(--k71-border)';
            });
        };
    })();
    </script>
</section>
