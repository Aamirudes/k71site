<div class="od-sheet-backdrop" data-od-sheet-backdrop></div>
<section class="od-sheet" data-od-sheet role="dialog" aria-modal="true" aria-labelledby="od-sheet-heading">
    <div class="od-sheet-handle"></div>
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:1px solid var(--od-hairline);">
        <div>
            <div class="od-kicker" style="margin-bottom:2px;">{{ $odSettings['collection_kicker'] ?? 'SALT LINE' }}</div>
            <h2 id="od-sheet-heading" data-od-sheet-title style="font-size:13px;font-weight:500;letter-spacing:0.2em;text-transform:uppercase;margin:0;">LOOK 03</h2>
            <p data-od-sheet-caption style="font-family:var(--od-font-serif);font-size:13px;color:var(--od-muted);margin:4px 0 0;"></p>
        </div>
        <button type="button" class="od-nav-btn" data-od-close-sheet aria-label="Close look sheet">✕</button>
    </div>

    <div class="od-sheet-body" data-od-sheet-items></div>

    @if(!empty($odSettings['show_buy_complete_look']))
        <div style="padding-top:12px;border-top:1px solid var(--od-hairline);display:flex;gap:10px;">
            <button type="button" class="od-sheet-btn" data-od-buy-complete style="flex:1;">BUY COMPLETE LOOK</button>
        </div>
    @endif
</section>
