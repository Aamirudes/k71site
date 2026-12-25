@php
    $brandName = $tokens['brand_name'] ?? ($vendor?->shop_name ?? 'Studio');
    $links = is_array($set['links'] ?? null) ? $set['links'] : [];
@endphp

<footer style="padding-block:56px 40px;background:color-mix(in srgb,var(--k71-ink) 3%,var(--k71-bg));">
    <div class="k71-wrap">
        <div class="k71-split-responsive" style="display:grid;grid-template-columns:1.4fr .8fr 1fr;gap:36px;padding-bottom:36px;border-bottom:1px solid var(--k71-border);">
            <div>
                <div style="font-family:var(--k71-font-h);font-size:22px;font-weight:800;" data-k71-token-brand>{{ $brandName }}</div>
                <p style="font-size:14px;color:var(--k71-muted);max-width:360px;margin-top:10px;" data-k71-editable="{{ $sec['id'] }}:tagline">{{ $set['tagline'] ?? '' }}</p>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--k71-muted);margin-bottom:12px;">Navigation</div>
                <div style="display:grid;gap:8px;font-size:14px;">
                    @foreach($links as $lnk)
                        <a href="{{ $lnk['url'] ?? '#' }}">{{ $lnk['label'] ?? '' }}</a>
                    @endforeach
                </div>
            </div>
            <div>
                @if(!empty($set['instagram_url']))
                    <a href="{{ $set['instagram_url'] }}" target="_blank" rel="noopener" class="k71-btn k71-btn-ghost" style="padding:8px 16px;font-size:12px;margin-bottom:14px;">Instagram ↗</a>
                @endif
                @if(!empty($set['show_newsletter']))
                    <div style="font-size:12px;color:var(--k71-muted);margin-bottom:8px;">Receive studio & collection dispatches</div>
                    <form onsubmit="event.preventDefault();window.k71Engine.showToast('Subscribed cleanly.');" style="display:flex;gap:8px;">
                        <input type="email" required placeholder="you@email.com" style="flex:1;padding:10px 12px;border-radius:var(--k71-btn-radius);border:1px solid var(--k71-border);background:var(--k71-surface);color:var(--k71-ink);font-size:12px;">
                        <button type="submit" class="k71-btn k71-btn-primary" style="padding:10px 16px;font-size:12px;">Join</button>
                    </form>
                @endif
            </div>
        </div>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;padding-top:20px;font-size:12px;color:var(--k71-muted);">
            <span data-k71-editable="{{ $sec['id'] }}:legal_note">{{ $set['legal_note'] ?? 'All rights reserved.' }}</span>
            <span>Powered by K71 Storefront Engine</span>
        </div>
    </div>
</footer>
