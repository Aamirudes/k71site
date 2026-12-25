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
    $scale = $t['type_scale'] ?? 'balanced';
    $width = $t['content_width'] ?? '1280px';
    $spacing = $t['section_spacing'] ?? 'balanced';
    $radius = (int) ($t['border_radius'] ?? 12);
    $btnShape = $t['button_shape'] ?? 'pill';
    $shadow = $t['shadow_style'] ?? 'subtle';
    $imgTreat = $t['image_treatment'] ?? 'natural';
    $motion = $t['animation_intensity'] ?? 'full';
    $reducedMotion = !empty($t['reduced_motion']) || $motion === 'reduced';
    $disable3dMob = !empty($t['disable_3d_mobile']);

    $btnRadius = match ($btnShape) {
        'sharp' => '2px',
        'soft' => '10px',
        default => '9999px',
    };
    $spacePy = match ($spacing) {
        'compact' => '3rem',
        'spacious' => '6.5rem',
        default => '4.75rem',
    };
    $scaleMult = match ($scale) {
        'compact' => '0.92',
        'editorial' => '1.14',
        default => '1.0',
    };
    $boxShadow = match ($shadow) {
        'none' => 'none',
        'elevated' => '0 24px 60px rgba(0,0,0,0.16)',
        default => '0 8px 26px rgba(0,0,0,0.06)',
    };

    $hexLuma = function (string $hex): float {
        $h = ltrim($hex, '#');
        if (strlen($h) !== 6) return 200.0;
        return 0.299 * hexdec(substr($h, 0, 2)) + 0.587 * hexdec(substr($h, 2, 2)) + 0.114 * hexdec(substr($h, 4, 2));
    };
    $appMode = $t['appearance_mode'] ?? 'theme-default';
    if ($appMode === 'dark' && $hexLuma($bg) >= 120) {
        $bg = '#0B0B0E';
        $surface = '#141419';
        $ink = '#F5F4F0';
        $muted = '#9CA3AF';
    } elseif ($appMode === 'light' && $hexLuma($bg) < 120) {
        $bg = '#F6F5F1';
        $surface = '#FFFFFF';
        $ink = '#111111';
        $muted = '#6B7280';
    }

    $brandName = $t['brand_name'] ?? ($vendor?->shop_name ?? $theme->name);
    $seoTitle = $config['seo']['title'] ?? $brandName;
    $seoDesc = $config['seo']['description'] ?? ($theme->tagline ?? '');

    $fontList = array_values(array_unique(array_filter([$hFont, $bFont])));
    $fontQuery = implode('&', array_map(fn ($f) => 'family=' . urlencode($f) . ':wght@300;400;500;600;700;800', $fontList));
    $storeUrl = $vendor ? route('storefront.show', $vendor->slug) : route('themes.marketplace.show', $theme->slug);
    $enquireUrl = $vendor ? route('storefront.enquire', $vendor->slug) : '';
@endphp
<!DOCTYPE html>
<html lang="en" class="k71-skin-{{ $layoutSkin }} {{ $reducedMotion ? 'k71-reduced-motion' : '' }} {{ $editorMode ? 'k71-editor-active' : '' }}" data-img-treatment="{{ $imgTreat }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seoTitle }}</title>
    @if($seoDesc !== '')
        <meta name="description" content="{{ $seoDesc }}">
    @endif
    @if(!empty($t['favicon_url']))
        <link rel="icon" href="{{ $t['favicon_url'] }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link id="k71-dynamic-fonts" rel="stylesheet" href="https://fonts.googleapis.com/css2?{{ $fontQuery }}&display=swap">

    <style id="k71-engine-styles">
        :root {
            --k71-bg: {{ $bg }};
            --k71-surface: {{ $surface }};
            --k71-ink: {{ $ink }};
            --k71-muted: {{ $muted }};
            --k71-accent: {{ $accent }};
            --k71-accent-ink: {{ $accentInk }};
            --k71-border: color-mix(in srgb, var(--k71-ink) 14%, transparent);
            --k71-font-h: '{{ $hFont }}', system-ui, -apple-system, sans-serif;
            --k71-font-b: '{{ $bFont }}', system-ui, -apple-system, sans-serif;
            --k71-width: {{ $width === '100%' ? '100%' : $width }};
            --k71-radius: {{ $radius }}px;
            --k71-btn-radius: {{ $btnRadius }};
            --k71-space: {{ $spacePy }};
            --k71-scale: {{ $scaleMult }};
            --k71-shadow: {{ $boxShadow }};
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: {{ $reducedMotion ? 'auto' : 'smooth' }}; }
        body {
            background: var(--k71-bg);
            color: var(--k71-ink);
            font-family: var(--k71-font-b);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            transition: background .25s ease, color .25s ease;
        }
        img { display: block; max-width: 100%; }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; color: inherit; background: none; border: 0; cursor: pointer; }

        .k71-wrap {
            width: 100%;
            max-width: var(--k71-width);
            margin-inline: auto;
            padding-inline: clamp(18px, 4vw, 56px);
        }
        .k71-sec {
            position: relative;
            padding-block: var(--k71-space);
            border-bottom: 1px solid var(--k71-border);
        }
        .k71-sec[data-padding="compact"] { padding-block: 2.5rem; }
        .k71-sec[data-padding="balanced"] { padding-block: 4.5rem; }
        .k71-sec[data-padding="spacious"] { padding-block: 6.75rem; }
        .k71-sec[data-align="center"] { text-align: center; }
        .k71-sec[data-align="center"] .k71-flex-actions { justify-content: center; }
        .k71-sec[data-align="right"] { text-align: right; }

        .k71-h1, h1, h2, h3, .k71-font-display {
            font-family: var(--k71-font-h);
            line-height: 1.04;
            letter-spacing: -0.025em;
        }
        .k71-eyebrow {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: var(--k71-muted);
            margin-bottom: 14px;
        }
        .k71-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 26px;
            border-radius: var(--k71-btn-radius);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .04em;
            transition: transform .2s ease, opacity .2s ease, background .2s ease;
        }
        .k71-btn-primary {
            background: var(--k71-accent);
            color: var(--k71-accent-ink);
        }
        .k71-btn-primary:hover { transform: translateY(-1px); opacity: .92; }
        .k71-btn-ghost {
            border: 1px solid var(--k71-border);
            background: transparent;
            color: var(--k71-ink);
        }
        .k71-btn-ghost:hover { border-color: var(--k71-ink); }

        .k71-card {
            background: var(--k71-surface);
            border: 1px solid var(--k71-border);
            border-radius: var(--k71-radius);
            box-shadow: var(--k71-shadow);
            overflow: hidden;
            transition: transform .28s ease, border-color .28s ease;
        }
        .k71-card:hover { border-color: color-mix(in srgb, var(--k71-ink) 32%, transparent); }

        /* Skin Visual Distinctions */
        .k71-skin-oval-editorial .k71-media-frame { border-radius: 50% / 44% !important; aspect-ratio: 3/4 !important; }
        .k71-skin-oval-editorial .k71-btn { letter-spacing: .14em; text-transform: uppercase; font-size: 11px; }
        .k71-skin-brutal-kinetic .k71-card { border-width: 1px; background: color-mix(in srgb, var(--k71-surface) 92%, var(--k71-accent) 4%); }
        .k71-skin-brutal-kinetic .k71-hero-title { text-transform: uppercase; font-weight: 800; }
        .k71-skin-industrial-scroll .k71-hero-title { text-transform: uppercase; letter-spacing: -0.03em; font-weight: 800; }
        .k71-skin-footwear-stage .k71-hero-stage { background: radial-gradient(circle at 50% 48%, color-mix(in srgb, var(--k71-surface) 55%, var(--k71-bg)) 0%, var(--k71-bg) 74%); }

        /* Image Treatments */
        [data-img-treatment="rounded"] .k71-media-frame { border-radius: calc(var(--k71-radius) + 6px); }
        [data-img-treatment="editorial-tint"] .k71-media-frame img { filter: sepia(.08) contrast(1.04); }
        [data-img-treatment="grayscale-hover"] .k71-media-frame img { filter: grayscale(100%) contrast(1.05); transition: filter .35s ease, transform .5s ease; }
        [data-img-treatment="grayscale-hover"] .k71-card:hover .k71-media-frame img { filter: grayscale(0%); }

        .k71-media-frame {
            position: relative;
            overflow: hidden;
            background: color-mix(in srgb, var(--k71-ink) 5%, var(--k71-surface));
            border-radius: calc(max(2px, var(--k71-radius) - 4px));
        }
        .k71-media-frame img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s cubic-bezier(.22,1,.36,1); }
        .k71-card:hover .k71-media-frame img { transform: scale(1.03); }

        @keyframes k71Marquee { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }
        .k71-marquee-track { display: flex; width: max-content; animation: k71Marquee var(--k71-marquee-dur, 24s) linear infinite; }
        .k71-reduced-motion .k71-marquee-track { animation: none; }

        /* Editor Click-to-Edit Overlays (ONLY in $editorMode) */
        .k71-editor-active [data-k71-section] { position: relative; transition: outline .15s ease; }
        .k71-editor-active [data-k71-section]:hover { outline: 2px dashed color-mix(in srgb, var(--k71-accent) 70%, #3b82f6); outline-offset: -2px; }
        .k71-editor-active [data-k71-section].k71-is-selected { outline: 2px solid #2563eb !important; outline-offset: -2px; }
        .k71-editor-active [data-k71-editable] { cursor: pointer !important; }
        .k71-editor-active [data-k71-editable]:hover { outline: 1px dotted #2563eb; outline-offset: 3px; }
        .k71-sec-badge {
            display: none;
            position: absolute;
            top: 8px;
            left: 12px;
            z-index: 40;
            background: #2563eb;
            color: #fff;
            font: 700 10px/1 Inter, system-ui, sans-serif;
            letter-spacing: .06em;
            text-transform: uppercase;
            padding: 5px 9px;
            border-radius: 999px;
            pointer-events: none;
        }
        .k71-editor-active [data-k71-section]:hover > .k71-sec-badge,
        .k71-editor-active [data-k71-section].k71-is-selected > .k71-sec-badge { display: inline-flex; }

        @media (max-width: 768px) {
            .k71-grid-responsive { grid-template-columns: 1fr !important; }
            .k71-split-responsive { grid-template-columns: 1fr !important; gap: 28px !important; }
            .k71-hide-mobile { display: none !important; }
            @if($disable3dMob)
                .k71-webgl-stage { display: none !important; }
            @endif
        }
    </style>
</head>
<body>

@if($isPreview && $forceDemo)
    <div style="background:color-mix(in srgb, var(--k71-accent) 12%, var(--k71-surface));border-bottom:1px solid var(--k71-border);padding:8px 18px;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;display:flex;align-items:center;justify-content:space-between;gap:12px;">
        <span>Preview Showcase Mode — Add products, portfolio works, or services to replace demo items automatically.</span>
        <span style="opacity:.7;">Theme Engine v4 · {{ $theme->name }}</span>
    </div>
@endif

<div id="k71-sections-root">
    @foreach($sections as $sec)
        @php
            $enabled = !empty($sec['enabled']);
            $partial = 'storefront.engine.sections.' . ($sec['type'] ?? 'story_split');
            $secStyle = $sec['style'] ?? [];
            $inlineStyle = '';
            if (!empty($secStyle['bg'])) $inlineStyle .= "background-color:{$secStyle['bg']};";
            if (!empty($secStyle['text'])) $inlineStyle .= "color:{$secStyle['text']};--k71-ink:{$secStyle['text']};";
            if (!$enabled) $inlineStyle .= "display:none;";
        @endphp
        @if(($enabled || $editorMode) && view()->exists($partial))
            <div class="k71-sec-shell"
                 data-k71-section="{{ $sec['id'] }}"
                 data-k71-type="{{ $sec['type'] }}"
                 data-k71-label="{{ $sec['label'] }}"
                 @if($inlineStyle !== '') style="{{ $inlineStyle }}" @endif>
                @if($editorMode)
                    <span class="k71-sec-badge">{{ $sec['label'] }}</span>
                @endif
                @include($partial, [
                    'sec' => $sec,
                    'set' => $sec['settings'] ?? [],
                    'secStyle' => $secStyle,
                    'tokens' => $tokens,
                    'layoutSkin' => $layoutSkin,
                    'theme' => $theme,
                    'vendor' => $vendor,
                    'products' => $products,
                    'vendorCategories' => $vendorCategories,
                    'portfolioItems' => $portfolioItems,
                    'businessItems' => $businessItems,
                    'isPreview' => $isPreview,
                    'editorMode' => $editorMode,
                    'forceDemo' => $forceDemo,
                    'storeUrl' => $storeUrl,
                    'enquireUrl' => $enquireUrl,
                ])
            </div>
        @endif
    @endforeach
</div>

{{-- Interactive Built-in K71 Bag Drawer --}}
<div id="k71-drawer-backdrop" style="position:fixed;inset:0;z-index:200;background:rgba(0,0,0,.55);backdrop-filter:blur(6px);display:none;" onclick="window.k71Engine.closeCart()"></div>
<aside id="k71-drawer" style="position:fixed;top:0;right:0;bottom:0;width:min(420px,92vw);z-index:201;background:var(--k71-surface);color:var(--k71-ink);border-left:1px solid var(--k71-border);display:none;flex-direction:column;box-shadow:-20px 0 60px rgba(0,0,0,.22);">
    <div style="padding:20px 24px;border-bottom:1px solid var(--k71-border);display:flex;align-items:center;justify-content:space-between;">
        <div>
            <div style="font-family:var(--k71-font-h);font-size:18px;font-weight:700;">Shopping Bag</div>
            <div style="font-size:12px;color:var(--k71-muted);" id="k71-drawer-sub">0 items</div>
        </div>
        <button type="button" onclick="window.k71Engine.closeCart()" style="width:34px;height:34px;border-radius:999px;border:1px solid var(--k71-border);display:grid;place-items:center;">✕</button>
    </div>
    <div id="k71-drawer-items" style="flex:1;overflow-y:auto;padding:20px 24px;"></div>
    <div style="padding:20px 24px;border-top:1px solid var(--k71-border);background:color-mix(in srgb,var(--k71-bg) 50%,var(--k71-surface));">
        <div style="display:flex;justify-content:space-between;font-weight:700;margin-bottom:14px;">
            <span>Subtotal</span>
            <span id="k71-drawer-total">₹0.00</span>
        </div>
        @if($vendor)
            <a href="{{ route('checkout.vendor', $vendor->id) }}" class="k71-btn k71-btn-primary" style="width:100%;">Proceed to Checkout →</a>
        @else
            <a href="{{ route('cart.index') }}" class="k71-btn k71-btn-primary" style="width:100%;">View Full Cart →</a>
        @endif
    </div>
</aside>

{{-- Fullscreen Portfolio / Media Lightbox --}}
<div id="k71-lightbox" style="position:fixed;inset:0;z-index:210;background:rgba(8,8,12,.94);color:#fff;display:none;align-items:center;justify-content:center;padding:24px;" onclick="if(event.target===this)window.k71Engine.closeLightbox()">
    <button type="button" onclick="window.k71Engine.closeLightbox()" style="position:absolute;top:20px;right:24px;width:42px;height:42px;border-radius:999px;border:1px solid rgba(255,255,255,.25);color:#fff;font-size:18px;">✕</button>
    <div style="max-width:960px;width:100%;text-align:center;">
        <img id="k71-lb-img" src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" alt="" style="max-height:76vh;width:auto;margin-inline:auto;border-radius:12px;object-fit:contain;">
        <div id="k71-lb-title" style="font-family:var(--k71-font-h);font-size:24px;font-weight:700;margin-top:18px;"></div>
        <div id="k71-lb-sub" style="font-size:14px;color:rgba(255,255,255,.72);margin-top:6px;"></div>
    </div>
</div>

{{-- Toast notification --}}
<div id="k71-toast" style="position:fixed;bottom:22px;left:50%;transform:translateX(-50%) translateY(20px);opacity:0;pointer-events:none;z-index:250;background:var(--k71-ink);color:var(--k71-bg);padding:10px 18px;border-radius:999px;font-size:12px;font-weight:700;transition:all .22s ease;"></div>

<script>
(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const isEditor = {{ $editorMode ? 'true' : 'false' }};

    function showToast(msg) {
        const el = document.getElementById('k71-toast');
        if (!el) return;
        el.textContent = msg;
        el.style.opacity = '1';
        el.style.transform = 'translateX(-50%) translateY(0)';
        clearTimeout(el._t);
        el._t = setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateX(-50%) translateY(16px)';
        }, 2500);
    }

    async function refreshCart() {
        try {
            const res = await fetch('/cart/data', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const count = data.count || 0;
            document.querySelectorAll('.k71-cart-count').forEach(el => { el.textContent = count; });
            const sub = document.getElementById('k71-drawer-sub');
            const tot = document.getElementById('k71-drawer-total');
            const list = document.getElementById('k71-drawer-items');
            if (sub) sub.textContent = `${count} item${count === 1 ? '' : 's'}`;
            if (tot) tot.textContent = data.subtotal_formatted || '₹0.00';
            if (list) {
                if (!data.items || data.items.length === 0) {
                    list.innerHTML = '<div style="padding:40px 0;text-align:center;color:var(--k71-muted);font-size:14px;">Your bag is currently empty.</div>';
                } else {
                    list.innerHTML = data.items.map(it => `
                        <div style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--k71-border);align-items:center;">
                            <img src="${it.image || '/images/product-placeholder.svg'}" style="width:56px;height:56px;border-radius:8px;object-fit:cover;">
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${it.title || 'Product'}</div>
                                <div style="font-size:12px;color:var(--k71-muted);">${it.variant_name || ''} · Qty ${it.quantity}</div>
                                <div style="font-size:13px;font-weight:700;margin-top:2px;">₹${((it.price || 0) / 100).toFixed(2)}</div>
                            </div>
                            <button type="button" onclick="window.k71Engine.removeCartItem(${it.id})" style="font-size:12px;color:var(--k71-muted);padding:4px 8px;">Remove</button>
                        </div>
                    `).join('');
                }
            }
        } catch (e) {}
    }

    window.k71Engine = {
        openCart() {
            document.getElementById('k71-drawer-backdrop').style.display = 'block';
            document.getElementById('k71-drawer').style.display = 'flex';
            refreshCart();
        },
        closeCart() {
            document.getElementById('k71-drawer-backdrop').style.display = 'none';
            document.getElementById('k71-drawer').style.display = 'none';
        },
        openLightbox(src, title, sub) {
            if (!src) return;
            document.getElementById('k71-lb-img').src = src;
            document.getElementById('k71-lb-title').textContent = title || '';
            document.getElementById('k71-lb-sub').textContent = sub || '';
            document.getElementById('k71-lightbox').style.display = 'flex';
        },
        closeLightbox() {
            document.getElementById('k71-lightbox').style.display = 'none';
        },
        async addToCart(productId, variantId = null) {
            if (!productId || String(productId).startsWith('demo-')) {
                showToast('Demo item preview — publish products in Inventory to accept live orders.');
                return;
            }
            try {
                const res = await fetch('/cart/add', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        product_id: Number(productId),
                        variant_id: variantId ? Number(variantId) : null,
                        quantity: 1,
                    }),
                });
                const out = await res.json();
                if (!res.ok) {
                    showToast(out.message || 'Unable to add item.');
                    return;
                }
                await refreshCart();
                this.openCart();
                showToast('Added to shopping bag');
            } catch (err) {
                showToast('Network error adding to bag');
            }
        },
        async removeCartItem(itemId) {
            await fetch('/cart/' + itemId, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            });
            refreshCart();
        },
        showToast,
    };

    if (!isEditor) {
        refreshCart();
    }

    // Optional progressive Three.js ambient background canvas for 3D showcase heroes
    const glStages = document.querySelectorAll('.k71-webgl-stage');
    if (glStages.length && !document.documentElement.classList.contains('k71-reduced-motion')) {
        glStages.forEach(canvas => {
            const ctx = canvas.getContext('2d');
            if (!ctx) return;
            let w, h, pts = [];
            const resize = () => {
                w = canvas.width = canvas.offsetWidth || 800;
                h = canvas.height = canvas.offsetHeight || 500;
                pts = Array.from({ length: 28 }, (_, i) => ({
                    x: (Math.sin(i * 7.3) * .5 + .5) * w,
                    y: (Math.cos(i * 4.1) * .5 + .5) * h,
                    vx: ((i % 2 ? 1 : -1) * 0.25),
                    vy: ((i % 3 ? -1 : 1) * 0.18),
                    r: 1.5 + (i % 4),
                }));
            };
            resize();
            window.addEventListener('resize', resize);
            const draw = () => {
                ctx.clearRect(0, 0, w, h);
                const ink = getComputedStyle(document.documentElement).getPropertyValue('--k71-accent').trim() || '#888';
                ctx.fillStyle = ink;
                ctx.strokeStyle = ink;
                pts.forEach((p, idx) => {
                    p.x = (p.x + p.vx + w) % w;
                    p.y = (p.y + p.vy + h) % h;
                    ctx.globalAlpha = 0.25;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fill();
                    for (let j = idx + 1; j < pts.length; j++) {
                        const dx = p.x - pts[j].x, dy = p.y - pts[j].y;
                        if (dx * dx + dy * dy < 18000) {
                            ctx.globalAlpha = 0.08;
                            ctx.beginPath();
                            ctx.moveTo(p.x, p.y);
                            ctx.lineTo(pts[j].x, pts[j].y);
                            ctx.stroke();
                        }
                    }
                });
                requestAnimationFrame(draw);
            };
            requestAnimationFrame(draw);
        });
    }

    // CLICK-TO-EDIT + REAL-TIME CONFIG PATCH BRIDGE (Editor Studio only)
    if (isEditor) {
        document.addEventListener('click', (e) => {
            const secEl = e.target.closest('[data-k71-section]');
            if (!secEl) return;
            e.preventDefault();
            e.stopPropagation();

            document.querySelectorAll('.k71-is-selected').forEach(el => el.classList.remove('k71-is-selected'));
            secEl.classList.add('k71-is-selected');

            const fieldEl = e.target.closest('[data-k71-editable]');
            const fieldKey = fieldEl ? (fieldEl.dataset.k71Editable.split(':')[1] || '') : '';
            window.parent?.postMessage({
                type: 'k71:select',
                sectionId: secEl.dataset.k71Section,
                sectionType: secEl.dataset.k71Type,
                field: fieldKey,
            }, window.location.origin);
        }, true);

        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin || !event.data) return;

            if (event.data.type === 'k71:highlightSection') {
                document.querySelectorAll('.k71-is-selected').forEach(el => el.classList.remove('k71-is-selected'));
                const target = document.querySelector(`[data-k71-section="${event.data.sectionId}"]`);
                if (target) {
                    target.classList.add('k71-is-selected');
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            if (event.data.type === 'k71:patchConfig') {
                const cfg = event.data.config || {};
                const tk = cfg.tokens || {};
                const root = document.documentElement;

                // 1. Live global token variables
                if (tk.bg_color) root.style.setProperty('--k71-bg', tk.bg_color);
                if (tk.surface_color) root.style.setProperty('--k71-surface', tk.surface_color);
                if (tk.ink_color) root.style.setProperty('--k71-ink', tk.ink_color);
                if (tk.muted_color) root.style.setProperty('--k71-muted', tk.muted_color);
                if (tk.accent_color) root.style.setProperty('--k71-accent', tk.accent_color);
                if (tk.accent_ink_color) root.style.setProperty('--k71-accent-ink', tk.accent_ink_color);
                if (tk.heading_font) root.style.setProperty('--k71-font-h', `'${tk.heading_font}', system-ui, sans-serif`);
                if (tk.body_font) root.style.setProperty('--k71-font-b', `'${tk.body_font}', system-ui, sans-serif`);
                if (tk.content_width) root.style.setProperty('--k71-width', tk.content_width);
                if (tk.border_radius !== undefined) root.style.setProperty('--k71-radius', `${tk.border_radius}px`);
                if (tk.button_shape) {
                    root.style.setProperty('--k71-btn-radius', tk.button_shape === 'sharp' ? '2px' : (tk.button_shape === 'soft' ? '10px' : '9999px'));
                }
                if (tk.section_spacing) {
                    root.style.setProperty('--k71-space', tk.section_spacing === 'compact' ? '3rem' : (tk.section_spacing === 'spacious' ? '6.5rem' : '4.75rem'));
                }
                if (tk.image_treatment) root.setAttribute('data-img-treatment', tk.image_treatment);
                root.classList.toggle('k71-reduced-motion', !!tk.reduced_motion || tk.animation_intensity === 'reduced');

                if (tk.heading_font || tk.body_font) {
                    const fl = [tk.heading_font, tk.body_font].filter(Boolean);
                    const link = document.getElementById('k71-dynamic-fonts');
                    if (link && fl.length) {
                        link.href = 'https://fonts.googleapis.com/css2?' + [...new Set(fl)].map(f => 'family=' + encodeURIComponent(f) + ':wght@300;400;500;600;700;800').join('&') + '&display=swap';
                    }
                }
                document.querySelectorAll('[data-k71-token-brand]').forEach(el => {
                    if (tk.brand_name) el.textContent = tk.brand_name;
                });
                document.querySelectorAll('[data-k71-token-logo]').forEach(img => {
                    if (tk.logo_url) { img.src = tk.logo_url; img.style.display = 'block'; }
                    else { img.style.display = 'none'; }
                });

                // 2. Live sections reordering, visibility, style, and field text/image patching
                const container = document.getElementById('k71-sections-root');
                const secs = Array.isArray(cfg.sections) ? cfg.sections : [];
                secs.forEach(s => {
                    const el = container?.querySelector(`[data-k71-section="${s.id}"]`);
                    if (!el) return;
                    container.appendChild(el); // live DOM reorder!
                    el.style.display = s.enabled === false ? 'none' : '';
                    const st = s.style || {};
                    el.style.backgroundColor = st.bg || '';
                    if (st.text) { el.style.color = st.text; el.style.setProperty('--k71-ink', st.text); }
                    else { el.style.color = ''; el.style.removeProperty('--k71-ink'); }

                    const secInner = el.querySelector('.k71-sec');
                    if (secInner) {
                        if (st.align) secInner.setAttribute('data-align', st.align);
                        if (st.padding) secInner.setAttribute('data-padding', st.padding);
                    }

                    const set = s.settings || {};
                    el.querySelectorAll(`[data-k71-editable^="${s.id}:"]`).forEach(target => {
                        const fieldKey = target.dataset.k71Editable.split(':')[1];
                        if (!fieldKey || set[fieldKey] === undefined) return;
                        if (target.tagName === 'IMG') {
                            if (set[fieldKey]) { target.src = set[fieldKey]; target.style.display = 'block'; }
                        } else {
                            target.textContent = String(set[fieldKey] || '');
                        }
                    });
                });
            }
        });
    }
})();
</script>
</body>
</html>
