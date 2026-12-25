@php
    $mediaLeft = ($sec['variant'] ?? 'media-left') === 'media-left';
    $img = $set['image_url'] ?? '';
@endphp

<section id="story" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div class="k71-split-responsive" style="display:grid;grid-template-columns:{{ $img ? '1fr 1fr' : '1fr' }};gap:56px;align-items:center;">
            @if($img && $mediaLeft)
                <div class="k71-media-frame" style="aspect-ratio:4/3;">
                    <img data-k71-editable="{{ $sec['id'] }}:image_url" src="{{ $img }}" alt="{{ $set['heading'] ?? '' }}" onerror="this.onerror=null;this.src='{{ $theme->resolved_thumbnail ?? '/themes/archive/' . $theme->theme_id . '.jpg' }}';">
                </div>
            @endif

            <div>
                <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'ATELIER STANDARD' }}</span>
                <h2 style="font-size:clamp(28px,3.8vw,46px);margin-bottom:18px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Materials, Intention & Craft' }}</h2>
                <p style="font-size:16px;color:var(--k71-muted);line-height:1.72;margin-bottom:26px;" data-k71-editable="{{ $sec['id'] }}:body">{{ $set['body'] ?? '' }}</p>
                @if(!empty($set['cta_label']))
                    <a href="{{ $set['cta_url'] ?: '#collection' }}" class="k71-btn k71-btn-ghost" data-k71-editable="{{ $sec['id'] }}:cta_label">{{ $set['cta_label'] }}</a>
                @endif
            </div>

            @if($img && !$mediaLeft)
                <div class="k71-media-frame" style="aspect-ratio:4/3;">
                    <img data-k71-editable="{{ $sec['id'] }}:image_url" src="{{ $img }}" alt="{{ $set['heading'] ?? '' }}" onerror="this.onerror=null;this.src='{{ $theme->resolved_thumbnail ?? '/themes/archive/' . $theme->theme_id . '.jpg' }}';">
                </div>
            @endif
        </div>
    </div>
</section>
