@php
    $sizes = array_values(array_filter(array_map('trim', explode(',', (string) ($set['sizes_csv'] ?? '30 ML, 50 ML, 100 ML')))));
    $firstProd = $products->first();
    $img = ($set['oval_image_url'] ?? '') ?: ($firstProd?->images?->first()?->image_path ? asset('storage/' . ltrim($firstProd->images->first()->image_path, '/')) : '');
    $fid = 'fr_' . preg_replace('/[^a-z0-9]/i', '', $sec['id']);
@endphp

<section id="fragrance-notes" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div class="k71-split-responsive" style="display:grid;grid-template-columns:1fr 1fr;gap:56px;align-items:center;">
            <div style="display:flex;justify-content:center;">
                <div class="k71-media-frame" style="width:100%;max-width:360px;aspect-ratio:3/4;border-radius:50% / 44%;border:1px solid var(--k71-border);display:grid;place-items:center;">
                    @if($img)
                        <img data-k71-editable="{{ $sec['id'] }}:oval_image_url" src="{{ $img }}" alt="{{ $set['heading'] ?? 'Fragrance' }}">
                    @else
                        <div style="font-family:var(--k71-font-h);font-size:28px;opacity:.4;letter-spacing:.1em;padding:24px;text-align:center;">BOTANICAL<br>EXTRAIT</div>
                    @endif
                </div>
            </div>

            <div>
                <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:concentration">{{ $set['concentration'] ?? 'EXTRAIT DE PARFUM' }}</span>
                <h2 style="font-size:clamp(28px,3.8vw,48px);margin-bottom:16px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Botanical Notes & Formulations' }}</h2>
                <p style="font-size:15px;color:var(--k71-muted);margin-bottom:28px;" data-k71-editable="{{ $sec['id'] }}:subcopy">{{ $set['subcopy'] ?? '' }}</p>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;border-top:1px solid var(--k71-border);border-bottom:1px solid var(--k71-border);padding-block:18px;margin-bottom:26px;" class="k71-grid-responsive">
                    <div>
                        <div style="font-size:10px;font-weight:700;letter-spacing:.16em;color:var(--k71-muted);margin-bottom:6px;">TOP NOTES</div>
                        <div style="font-size:13px;font-weight:600;" data-k71-editable="{{ $sec['id'] }}:top_note">{{ $set['top_note'] ?? 'Bergamot, White Neroli' }}</div>
                    </div>
                    <div>
                        <div style="font-size:10px;font-weight:700;letter-spacing:.16em;color:var(--k71-muted);margin-bottom:6px;">HEART NOTES</div>
                        <div style="font-size:13px;font-weight:600;" data-k71-editable="{{ $sec['id'] }}:heart_note">{{ $set['heart_note'] ?? 'Iris Pallida, Damask Rose' }}</div>
                    </div>
                    <div>
                        <div style="font-size:10px;font-weight:700;letter-spacing:.16em;color:var(--k71-muted);margin-bottom:6px;">BASE NOTES</div>
                        <div style="font-size:13px;font-weight:600;" data-k71-editable="{{ $sec['id'] }}:base_note">{{ $set['base_note'] ?? 'Atlas Cedar, Sandalwood' }}</div>
                    </div>
                </div>

                @if(!empty($sizes))
                    <div style="font-size:10px;font-weight:700;letter-spacing:.16em;color:var(--k71-muted);margin-bottom:10px;">SELECT VOLUME</div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:24px;">
                        @foreach($sizes as $idx => $sz)
                            <button type="button"
                                    onclick="document.querySelectorAll('.{{ $fid }}-sz').forEach(b=>b.style.borderColor='var(--k71-border)');this.style.borderColor='var(--k71-ink)';document.getElementById('{{ $fid }}-picked').textContent='Selected: {{ $sz }}';"
                                    class="{{ $fid }}-sz"
                                    style="padding:9px 18px;border-radius:999px;border:1px solid {{ $idx === 0 ? 'var(--k71-ink)' : 'var(--k71-border)' }};font-size:12px;font-weight:700;">
                                {{ $sz }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:16px;">
                    @if($firstProd)
                        <button type="button" onclick="window.k71Engine.addToCart({{ $firstProd->id }})" class="k71-btn k71-btn-primary">Add to Bag</button>
                    @else
                        <button type="button" onclick="window.k71Engine.addToCart('demo-scent')" class="k71-btn k71-btn-primary">Add Fragrance to Bag</button>
                    @endif
                    <span id="{{ $fid }}-picked" style="font-size:12px;color:var(--k71-muted);">Selected: {{ $sizes[0] ?? '50 ML' }}</span>
                </div>
            </div>
        </div>
    </div>
</section>
