@php
    $mode = $set['mode'] ?? 'both';
    $dbTeam = in_array($mode, ['both', 'team'], true) ? $businessItems->where('type', 'team') : collect();
    $dbTesti = in_array($mode, ['both', 'testimonials'], true) ? $businessItems->where('type', 'testimonial') : collect();
    $rows = $dbTeam->merge($dbTesti)->map(fn ($r) => ['title' => $r->title, 'subtitle' => $r->description ?: $r->subtitle, 'image_url' => $r->image_url])->all();
    if (empty($rows)) {
        $rows = is_array($set['items'] ?? null) ? $set['items'] : [];
    }
@endphp

<section class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'LEADERSHIP & PROOF' }}</span>
        <h2 style="font-size:clamp(28px,3.6vw,44px);margin-bottom:32px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Built by Specialists' }}</h2>

        <div class="k71-grid-responsive" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:22px;">
            @foreach($rows as $row)
                <div class="k71-card" style="padding:26px;">
                    @if(!empty($row['image_url']))
                        <img src="{{ $row['image_url'] }}" alt="{{ $row['title'] ?? '' }}" style="width:56px;height:56px;border-radius:999px;object-fit:cover;margin-bottom:16px;">
                    @endif
                    <div style="font-family:var(--k71-font-h);font-size:19px;font-weight:700;">{{ $row['title'] ?? '' }}</div>
                    @if(!empty($row['subtitle']))
                        <p style="font-size:14px;color:var(--k71-muted);margin-top:8px;">{{ $row['subtitle'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
