@php
    $brandName = $tokens['brand_name'] ?? ($vendor?->shop_name ?? 'Studio');
    $logoUrl = $tokens['logo_url'] ?? '';
    $sticky = !empty($set['sticky']);
    $transparent = !empty($set['transparent']);
    $logoCenter = ($set['logo_position'] ?? 'left') === 'center';
    $links = is_array($set['links'] ?? null) ? $set['links'] : [];
    $isCommerce = ($theme->main_category_slug ?? 'ecommerce-stores') === 'ecommerce-stores';
@endphp

@if(!empty($set['announcement_enabled']) && !empty($set['announcement_text']))
    <div style="background:var(--k71-accent);color:var(--k71-accent-ink);text-align:center;font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:8px 16px;"
         data-k71-editable="{{ $sec['id'] }}:announcement_text">
        {{ $set['announcement_text'] }}
    </div>
@endif

<header style="{{ $sticky ? 'position:sticky;top:0;' : 'position:relative;' }}z-index:80;background:{{ $transparent ? 'transparent' : 'color-mix(in srgb, var(--k71-bg) 92%, transparent)' }};backdrop-filter:blur(12px);border-bottom:1px solid var(--k71-border);">
    <div class="k71-wrap" style="min-height:72px;display:flex;align-items:center;justify-content:space-between;gap:20px;">
        @if(!$logoCenter)
            <a href="{{ $storeUrl }}" style="display:inline-flex;align-items:center;gap:10px;font-family:var(--k71-font-h);font-size:19px;font-weight:800;letter-spacing:-.02em;">
                @if($logoUrl || $editorMode)
                    <img data-k71-token-logo src="{{ $logoUrl ?: 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=' }}" alt="{{ $brandName }}" style="height:32px;width:auto;{{ $logoUrl ? '' : 'display:none;' }}">
                @endif
                <span data-k71-token-brand>{{ $brandName }}</span>
            </a>
        @endif

        <nav class="k71-hide-mobile" style="display:flex;align-items:center;gap:26px;font-size:13px;font-weight:600;">
            @foreach($links as $lnk)
                <a href="{{ $lnk['url'] ?? '#' }}" style="opacity:.85;transition:opacity .2s;">{{ $lnk['label'] ?? '' }}</a>
            @endforeach
        </nav>

        @if($logoCenter)
            <a href="{{ $storeUrl }}" style="display:inline-flex;align-items:center;gap:10px;font-family:var(--k71-font-h);font-size:20px;font-weight:800;letter-spacing:.04em;">
                @if($logoUrl || $editorMode)
                    <img data-k71-token-logo src="{{ $logoUrl ?: 'data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=' }}" alt="{{ $brandName }}" style="height:32px;width:auto;{{ $logoUrl ? '' : 'display:none;' }}">
                @endif
                <span data-k71-token-brand>{{ $brandName }}</span>
            </a>
        @endif

        <div style="display:flex;align-items:center;gap:12px;">
            @if(!empty($set['cta_label']))
                <a href="{{ $set['cta_url'] ?: '#enquire' }}" class="k71-btn k71-btn-ghost" style="padding:8px 16px;font-size:12px;" data-k71-editable="{{ $sec['id'] }}:cta_label">
                    {{ $set['cta_label'] }}
                </a>
            @endif
            @if($isCommerce && !empty($set['show_cart']))
                <button type="button" onclick="window.k71Engine.openCart()" class="k71-btn k71-btn-primary" style="padding:8px 16px;font-size:12px;">
                    Bag (<span class="k71-cart-count">0</span>)
                </button>
            @endif
        </div>
    </div>
</header>
