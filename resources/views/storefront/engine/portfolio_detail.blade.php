@php
    $t = $tokens ?? [];
    $bg = $t['bg_color'] ?? '#F7F5F2';
    $surface = $t['surface_color'] ?? '#FFFFFF';
    $ink = $t['ink_color'] ?? '#141414';
    $muted = $t['muted_color'] ?? '#66635E';
    $accent = $t['accent_color'] ?? '#111111';
    $accentInk = $t['accent_ink_color'] ?? '#FFFFFF';
    $hFont = $t['heading_font'] ?? 'Space Grotesk';
    $bFont = $t['body_font'] ?? 'Inter';
    $brandName = $t['brand_name'] ?? $vendor->shop_name;
    $homeUrl = route('storefront.show', $vendor->slug) . (!empty($isPreview) ? '?preview=1' : '');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $item->title }} — {{ $brandName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family={{ urlencode($hFont) }}:wght@500;700;800&family={{ urlencode($bFont) }}:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body{margin:0;background:{{ $bg }};color:{{ $ink }};font-family:'{{ $bFont }}',system-ui,sans-serif;line-height:1.65}
        h1,h2,h3{font-family:'{{ $hFont }}',system-ui,sans-serif;line-height:1.08}
        .wrap{max-width:1120px;margin:0 auto;padding:42px 24px}
        .back{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border:1px solid color-mix(in srgb,{{ $ink }} 18%,transparent);border-radius:999px;font-size:12px;font-weight:700;text-decoration:none;color:{{ $ink }}}
        .meta{display:flex;flex-wrap:wrap;gap:24px;margin:20px 0 32px;font-size:13px;color:{{ $muted }}}
        .cover{width:100%;max-height:70vh;object-fit:cover;border-radius:{{ (int)($t['border_radius'] ?? 12) }}px;margin:28px 0}
        .more{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:20px;margin-top:42px}
        .card{background:{{ $surface }};border:1px solid color-mix(in srgb,{{ $ink }} 14%,transparent);border-radius:{{ (int)($t['border_radius'] ?? 12) }}px;overflow:hidden;text-decoration:none;color:inherit;display:block}
        .cta{display:inline-block;margin-top:24px;padding:12px 26px;background:{{ $accent }};color:{{ $accentInk }};border-radius:999px;font-weight:700;font-size:13px;text-decoration:none}
    </style>
</head>
<body>
    <div class="wrap">
        <a href="{{ $homeUrl }}" class="back">← Back to {{ $brandName }}</a>
        <div style="margin-top:28px;font-size:11px;font-weight:700;letter-spacing:.18em;text-transform:uppercase;color:{{ $muted }}">{{ $item->category ?: 'CASE STUDY' }}</div>
        <h1 style="font-size:clamp(32px,5vw,64px);margin:12px 0;">{{ $item->title }}</h1>
        <div class="meta">
            @if($item->client_name)<span>Client: <strong>{{ $item->client_name }}</strong></span>@endif
            @if($item->year)<span>Year: <strong>{{ $item->year }}</strong></span>@endif
        </div>
        @if($item->summary)
            <p style="font-size:19px;max-width:740px;color:{{ $muted }};">{{ $item->summary }}</p>
        @endif
        @if($item->cover_image)
            <img class="cover" src="{{ $item->cover_image }}" alt="{{ $item->title }}">
        @endif
        @if($item->body)
            <div style="max-width:780px;font-size:16px;white-space:pre-line;">{{ $item->body }}</div>
        @endif
        @if($item->external_url)
            <a href="{{ $item->external_url }}" target="_blank" rel="noopener" class="cta">Visit Live Project ↗</a>
        @endif

        @if($moreItems->isNotEmpty())
            <h2 style="margin-top:72px;font-size:26px;">More Selected Works</h2>
            <div class="more">
                @foreach($moreItems as $m)
                    <a class="card" href="{{ route('storefront.portfolio.show', ['slug' => $vendor->slug, 'projectSlug' => $m->slug]) }}{{ !empty($isPreview) ? '?preview=1' : '' }}">
                        @if($m->cover_image)
                            <img src="{{ $m->cover_image }}" alt="{{ $m->title }}" style="width:100%;aspect-ratio:4/3;object-fit:cover;">
                        @endif
                        <div style="padding:18px;">
                            <div style="font-size:11px;color:{{ $muted }};text-transform:uppercase;letter-spacing:.12em;">{{ $m->category ?: 'Work' }}</div>
                            <div style="font-weight:700;font-size:17px;margin-top:6px;">{{ $m->title }}</div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>
