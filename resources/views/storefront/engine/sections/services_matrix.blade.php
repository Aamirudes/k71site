@php
    $dbServices = $businessItems->where('type', 'service')->values();
    $fallback = is_array($set['items'] ?? null) ? $set['items'] : [];
    $sourceMode = $set['source_mode'] ?? 'auto';
    if ($sourceMode === 'custom_items') {
        $rows = $fallback;
    } elseif ($sourceMode === 'live_db') {
        $rows = $dbServices->map(fn ($s) => ['title' => $s->title, 'subtitle' => $s->description ?: $s->subtitle])->all();
    } else {
        $rows = $dbServices->isNotEmpty()
            ? $dbServices->map(fn ($s) => ['title' => $s->title, 'subtitle' => $s->description ?: $s->subtitle])->all()
            : $fallback;
    }
    $isSheet = ($sec['variant'] ?? '') === 'numbered-sheet';
@endphp

<section id="services" class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap">
        <div style="max-width:680px;margin-bottom:36px;">
            <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'CAPABILITIES' }}</span>
            <h2 style="font-size:clamp(28px,3.8vw,46px);" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'End-to-End Execution' }}</h2>
            @if(!empty($set['subcopy']))
                <p style="font-size:15px;color:var(--k71-muted);margin-top:12px;" data-k71-editable="{{ $sec['id'] }}:subcopy">{{ $set['subcopy'] }}</p>
            @endif
        </div>

        @if($isSheet)
            <div style="border-top:1px solid var(--k71-border);">
                @foreach($rows as $idx => $rw)
                    <div class="k71-split-responsive" style="display:grid;grid-template-columns:.45fr 1fr auto;gap:24px;align-items:center;padding-block:26px;border-bottom:1px solid var(--k71-border);">
                        <span style="font-family:var(--k71-font-h);font-size:13px;font-weight:700;color:var(--k71-accent);letter-spacing:.12em;">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <h3 style="font-size:21px;">{{ $rw['title'] ?? '' }}</h3>
                            @if(!empty($rw['subtitle']))
                                <p style="font-size:14px;color:var(--k71-muted);margin-top:6px;">{{ $rw['subtitle'] }}</p>
                            @endif
                        </div>
                        @if(!empty($set['show_cta_on_items']))
                            <a href="#enquire" class="k71-btn k71-btn-ghost" style="padding:8px 18px;font-size:12px;">Inquire →</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="k71-grid-responsive" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px;">
                @foreach($rows as $idx => $rw)
                    <div class="k71-card" style="padding:26px;">
                        <span style="font-size:11px;font-weight:800;color:var(--k71-accent);letter-spacing:.16em;">0{{ $idx + 1 }}</span>
                        <h3 style="font-size:20px;margin-top:12px;">{{ $rw['title'] ?? '' }}</h3>
                        @if(!empty($rw['subtitle']))
                            <p style="font-size:14px;color:var(--k71-muted);margin-top:10px;">{{ $rw['subtitle'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
