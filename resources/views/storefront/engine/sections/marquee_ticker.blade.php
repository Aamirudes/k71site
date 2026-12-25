@php
    $phrases = array_values(array_filter(array_map('trim', explode(',', (string) ($set['items_text'] ?? 'LIMITED EDITION, WORLDWIDE DISPATCH, AUTHENTIC CRAFT')))));
    $sep = $set['separator'] ?? '•';
    $dur = max(10, (int) ($set['speed_seconds'] ?? 24));
    $outline = ($sec['variant'] ?? '') === 'hairline-outline';
@endphp

<section style="overflow:hidden;border-bottom:1px solid var(--k71-border);padding-block:16px;background:{{ $outline ? 'transparent' : 'var(--k71-accent)' }};color:{{ $outline ? 'var(--k71-ink)' : 'var(--k71-accent-ink)' }};--k71-marquee-dur:{{ $dur }}s;"
         data-k71-editable="{{ $sec['id'] }}:items_text">
    <div class="k71-marquee-track" style="gap:34px;font-family:var(--k71-font-h);font-size:13px;font-weight:700;letter-spacing:.18em;text-transform:uppercase;">
        @for($loopCopy = 0; $loopCopy < 4; $loopCopy++)
            @foreach($phrases as $ph)
                <span style="white-space:nowrap;">{{ $ph }}</span>
                <span style="opacity:.45;">{{ $sep }}</span>
            @endforeach
        @endfor
    </div>
</section>
