@php
    $slides = is_array($set['items'] ?? null) ? $set['items'] : [];
    $ratio = match ($set['aspect_ratio'] ?? 'portrait') {
        'square' => '1/1',
        'landscape' => '16/10',
        default => '3/4',
    };
@endphp

<section id="lookbook" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:end;gap:20px;margin-bottom:36px;">
            <div style="max-width:600px;">
                <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'LOOKBOOK' }}</span>
                <h2 style="font-size:clamp(28px,4vw,48px);" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Editorial Silhouette Study' }}</h2>
            </div>
            <p style="font-size:14px;color:var(--k71-muted);max-width:420px;" data-k71-editable="{{ $sec['id'] }}:subcopy">{{ $set['subcopy'] ?? '' }}</p>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:24px;">
            @foreach($slides as $idx => $sl)
                @php
                    $prodImg = $products->get($idx)?->images?->first()?->image_path ? asset('storage/' . ltrim($products->get($idx)->images->first()->image_path, '/')) : '';
                    $src = ($sl['image_url'] ?? '') ?: $prodImg;
                @endphp
                <div class="k71-card" style="padding:14px;">
                    <div class="k71-media-frame" style="aspect-ratio:{{ $ratio }};">
                        @if($src)
                            <img src="{{ $src }}" alt="{{ $sl['title'] ?? 'Look' }}">
                        @else
                            <div style="width:100%;height:100%;display:grid;place-items:center;font-family:var(--k71-font-h);font-size:28px;font-weight:800;opacity:.22;padding:24px;text-align:center;">
                                LOOK 0{{ $idx + 1 }}
                            </div>
                        @endif
                    </div>
                    <div style="padding:16px 6px 6px;">
                        <div style="font-family:var(--k71-font-h);font-size:17px;font-weight:700;">{{ $sl['title'] ?? '' }}</div>
                        @if(!empty($sl['subtitle']))
                            <div style="font-size:13px;color:var(--k71-muted);margin-top:4px;">{{ $sl['subtitle'] }}</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
