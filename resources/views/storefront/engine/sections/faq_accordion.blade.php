@php
    $dbFaqs = $businessItems->where('type', 'faq')->map(fn ($r) => ['title' => $r->title, 'subtitle' => $r->description ?: $r->subtitle])->all();
    $rows = !empty($dbFaqs) ? $dbFaqs : (is_array($set['items'] ?? null) ? $set['items'] : []);
@endphp

<section class="k71-sec" data-align="{{ $secStyle['align'] ?? 'left' }}" data-padding="{{ $secStyle['padding'] ?? 'inherit' }}">
    <div class="k71-wrap" style="max-width:920px;">
        <span class="k71-eyebrow" data-k71-editable="{{ $sec['id'] }}:eyebrow">{{ $set['eyebrow'] ?? 'FAQ' }}</span>
        <h2 style="font-size:clamp(26px,3.4vw,42px);margin-bottom:28px;" data-k71-editable="{{ $sec['id'] }}:heading">{{ $set['heading'] ?? 'Frequently Asked Questions' }}</h2>

        <div style="border-top:1px solid var(--k71-border);">
            @foreach($rows as $fq)
                <details style="border-bottom:1px solid var(--k71-border);padding-block:18px;">
                    <summary style="font-family:var(--k71-font-h);font-size:17px;font-weight:700;cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;">
                        <span>{{ $fq['title'] ?? '' }}</span>
                        <span style="opacity:.5;">+</span>
                    </summary>
                    <p style="margin-top:12px;font-size:14px;color:var(--k71-muted);line-height:1.65;">{{ $fq['subtitle'] ?? '' }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
