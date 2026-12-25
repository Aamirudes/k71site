@php
    $variant = $sec['variant'] ?? 'editorial-split';
    $align = $secStyle['align'] ?? 'left';
    $pad = $secStyle['padding'] ?? 'inherit';
    $heroImg = $set['image_url'] ?? '';
    $scrim = max(0, min(85, (int) ($set['overlay_opacity'] ?? 24))) / 100;
@endphp

<section class="k71-sec {{ $variant === 'footwear-cutout' ? 'k71-hero-stage' : '' }}"
         data-align="{{ $align }}"
         data-padding="{{ $pad }}"
         style="overflow:hidden;min-height:{{ in_array($variant, ['industrial-fullbleed', 'kinetic-stage', 'footwear-cutout'], true) ? '84vh' : '74vh' }};display:flex;align-items:center;">

    @if(!empty($set['enable_webgl']))
        <canvas class="k71-webgl-stage" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;z-index:1;"></canvas>
    @endif

    @if($variant === 'footwear-cutout' && !empty($set['watermark']))
        <div aria-hidden="true"
             data-k71-editable="{{ $sec['id'] }}:watermark"
             style="position:absolute;inset-inline:0;top:46%;transform:translateY(-50%);text-align:center;font-family:var(--k71-font-h);font-size:clamp(68px,16vw,210px);font-weight:900;line-height:.88;letter-spacing:-.04em;color:color-mix(in srgb,var(--k71-ink) 9%,transparent);pointer-events:none;user-select:none;white-space:nowrap;z-index:1;">
            {{ $set['watermark'] }}
        </div>
    @endif

    @if($variant === 'industrial-fullbleed' && $heroImg)
        <img data-k71-editable="{{ $sec['id'] }}:image_url"
             src="{{ $heroImg }}"
             onerror="this.onerror=null;this.src='{{ $theme->resolved_thumbnail ?? '/themes/archive/' . $theme->theme_id . '.jpg' }}';"
             alt="{{ $set['heading'] ?? '' }}"
             style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:{{ $set['focal_point'] ?? 'center' }};z-index:0;">
        <div style="position:absolute;inset:0;background:linear-gradient(180deg, rgba(8,10,16,{{ $scrim + 0.18 }}), rgba(8,10,16,{{ min(0.88, $scrim + 0.55) }}));z-index:1;"></div>
    @endif

    <div class="k71-wrap" style="position:relative;z-index:3;width:100%;">
        @if($variant === 'industrial-fullbleed')
            <div style="max-width:860px;{{ $align === 'center' ? 'margin-inline:auto;' : '' }}padding-block:48px;color:#FFFFFF;">
                <span class="k71-eyebrow" style="color:var(--k71-accent);" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? '' }}</span>
                <h1 class="k71-hero-title" style="font-size:calc(clamp(40px,7vw,92px) * var(--k71-scale));margin-bottom:20px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? '' }}</h1>
                <p style="font-size:clamp(16px,1.5vw,20px);opacity:.86;max-width:620px;margin-bottom:32px;{{ $align === 'center' ? 'margin-inline:auto;' : '' }}" data-k71-editable="{{ $sec['id'] }}:subheading">{{ $set['subheading'] ?? '' }}</p>
                <div class="k71-flex-actions" style="display:flex;flex-wrap:wrap;gap:14px;">
                    @if(!empty($set['cta_label']))
                        <a href="{{ $set['cta_url'] ?: '#collection' }}" class="k71-btn k71-btn-primary" data-k71-editable="{{ $sec['id'] }}:cta_label">{{ $set['cta_label'] }}</a>
                    @endif
                    @if(!empty($set['secondary_cta_label']))
                        <a href="{{ $set['secondary_cta_url'] ?: '#story' }}" class="k71-btn k71-btn-ghost" style="border-color:rgba(255,255,255,.35);color:#fff;" data-k71-editable="{{ $sec['id'] }}:secondary_cta_label">{{ $set['secondary_cta_label'] }}</a>
                    @endif
                </div>
            </div>

        @elseif($variant === 'kinetic-stage')
            <div style="max-width:960px;padding-block:36px;">
                <span class="k71-eyebrow" style="color:var(--k71-accent);" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? '' }}</span>
                <h1 class="k71-hero-title" style="font-size:calc(clamp(44px,7.5vw,106px) * var(--k71-scale));margin-bottom:24px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? '' }}</h1>
                <div class="k71-split-responsive" style="display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:end;margin-top:24px;">
                    <div>
                        <p style="font-size:clamp(16px,1.4vw,20px);color:var(--k71-muted);max-width:540px;margin-bottom:28px;" data-k71-editable="{{ $sec['id'] }}:subheading">{{ $set['subheading'] ?? '' }}</p>
                        <div class="k71-flex-actions" style="display:flex;flex-wrap:wrap;gap:14px;">
                            @if(!empty($set['cta_label']))
                                <a href="{{ $set['cta_url'] ?: '#works' }}" class="k71-btn k71-btn-primary" data-k71-editable="{{ $sec['id'] }}:cta_label">{{ $set['cta_label'] }}</a>
                            @endif
                            @if(!empty($set['secondary_cta_label']))
                                <a href="{{ $set['secondary_cta_url'] ?: '#enquire' }}" class="k71-btn k71-btn-ghost" data-k71-editable="{{ $sec['id'] }}:secondary_cta_label">{{ $set['secondary_cta_label'] }}</a>
                            @endif
                        </div>
                    </div>
                    @if($heroImg)
                        <div class="k71-media-frame" style="aspect-ratio:16/10;border:1px solid var(--k71-border);">
                            <img data-k71-editable="{{ $sec['id'] }}:image_url" src="{{ $heroImg }}" onerror="this.onerror=null;this.src='{{ $theme->resolved_thumbnail ?? '/themes/archive/' . $theme->theme_id . '.jpg' }}';" alt="{{ $set['heading'] ?? '' }}" style="object-position:{{ $set['focal_point'] ?? 'center' }};">
                        </div>
                    @endif
                </div>
            </div>

        @else
            <div class="k71-split-responsive" style="display:grid;grid-template-columns:{{ $heroImg ? '1.05fr .95fr' : '1fr' }};gap:clamp(28px,5vw,72px);align-items:center;">
                <div>
                    <span class="k71-eyebrow" style="color:var(--k71-accent);" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? '' }}</span>
                    <h1 class="k71-hero-title" style="font-size:calc(clamp(38px,6vw,78px) * var(--k71-scale));margin-bottom:20px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? '' }}</h1>
                    <p style="font-size:clamp(15px,1.3vw,19px);color:var(--k71-muted);max-width:560px;margin-bottom:32px;{{ $align === 'center' ? 'margin-inline:auto;' : '' }}" data-k71-editable="{{ $sec['id'] }}:subheading">{{ $set['subheading'] ?? '' }}</p>
                    <div class="k71-flex-actions" style="display:flex;flex-wrap:wrap;gap:14px;">
                        @if(!empty($set['cta_label']))
                            <a href="{{ $set['cta_url'] ?: '#collection' }}" class="k71-btn k71-btn-primary" data-k71-editable="{{ $sec['id'] }}:cta_label">{{ $set['cta_label'] }}</a>
                        @endif
                        @if(!empty($set['secondary_cta_label']))
                            <a href="{{ $set['secondary_cta_url'] ?: '#story' }}" class="k71-btn k71-btn-ghost" data-k71-editable="{{ $sec['id'] }}:secondary_cta_label">{{ $set['secondary_cta_label'] }}</a>
                        @endif
                    </div>
                </div>
                @if($heroImg)
                    <div style="display:flex;justify-content:center;">
                        <div class="k71-media-frame" style="width:100%;max-width:{{ $variant === 'oval-framed' ? '400px' : '560px' }};aspect-ratio:{{ $variant === 'oval-framed' ? '3/4' : '4/4' }};border-radius:{{ $variant === 'oval-framed' ? '50% / 44%' : 'var(--k71-radius)' }};box-shadow:var(--k71-shadow);">
                            <img data-k71-editable="{{ $sec['id'] }}:image_url"
                                 src="{{ $heroImg }}"
                                 onerror="this.onerror=null;this.src='{{ $theme->resolved_thumbnail ?? '/themes/archive/' . $theme->theme_id . '.jpg' }}';"
                                 alt="{{ $set['heading'] ?? '' }}"
                                 style="object-position:{{ $set['focal_point'] ?? 'center' }};">
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
