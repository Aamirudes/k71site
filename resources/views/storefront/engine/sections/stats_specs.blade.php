@php
    $items = is_array($set['items'] ?? null) ? $set['items'] : [];
@endphp

<section class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'compact' }}">
    <div class="k71-wrap">
        @if(!empty($set['heading']))
            <h2 style="font-size:clamp(24px,3vw,36px);margin-bottom:26px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] }}</h2>
        @endif
        <div class="k71-grid-responsive" style="display:grid;grid-template-columns:repeat({{ max(2, min(4, count($items))) }},minmax(0,1fr));gap:20px;">
            @foreach($items as $stat)
                <div style="padding:20px;border:1px solid var(--k71-border);border-radius:var(--k71-radius);background:var(--k71-surface);">
                    <div style="font-family:var(--k71-font-h);font-size:clamp(28px,3.2vw,44px);font-weight:800;color:var(--k71-accent);">{{ $stat['title'] ?? '' }}</div>
                    <div style="font-size:13px;color:var(--k71-muted);margin-top:6px;">{{ $stat['subtitle'] ?? '' }}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
