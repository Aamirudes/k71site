@php
    $auService = app(\App\Services\Storefront\Themes\AuroraThemeService::class);
    $auPayload = $auService->buildPayload($vendor ?? null, $config ?? [], $products ?? null, $forceDemo ?? false);
    $auSettings = $auPayload['settings'];
    $auProducts = $auPayload['products'];
    $auAccent = $auSettings['accent_color'] ?? '#10b981';

    $bagCount = 0;
    if (auth()->check()) {
        $bagCount = \App\Models\CartItem::whereHas('cart', fn ($q) => $q->where('user_id', auth()->id()))->sum('quantity');
    } elseif (session()->has('guest_cart')) {
        $bagCount = collect(session('guest_cart', []))->sum('quantity');
    }

    $socials = [
        [
            'label' => 'X',
            'url' => $auSettings['social_x_url'] ?? '#',
            'path' => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
        ],
        [
            'label' => 'LinkedIn',
            'url' => $auSettings['social_linkedin_url'] ?? '#',
            'path' => 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 1 1 0-4.124 2.062 2.062 0 0 1 0 4.124zM7.119 20.452H3.554V9h3.565v11.452z',
        ],
        [
            'label' => 'Instagram',
            'url' => $auSettings['social_instagram_url'] ?? '#',
            'path' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zM12 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z',
        ],
    ];
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('themes/aurora/css/aurora.css') }}?v=1">

<div class="aurora-root" style="--au-accent: {{ $auAccent }};">
    {{-- Transparent Fixed Navbar Matching Aurora Reference --}}
    <nav class="au-nav" aria-label="Aurora Store Navigation">
        <div class="au-nav-left">
            <a href="#aurora-top" aria-label="{{ $auPayload['brand_name'] }}" style="display:inline-flex;align-items:center;">
                @if(!empty($auSettings['use_car_emblem']))
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
                        <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.5 2.8C1.4 11 1 11.9 1 13v3c0 .6.4 1 1 1h2" />
                        <circle cx="7" cy="17" r="2" />
                        <path d="M9 17h6" />
                        <circle cx="17" cy="17" r="2" />
                    </svg>
                @else
                    <span style="font-family:var(--au-font-display);font-weight:700;font-size:17px;letter-spacing:-0.02em;color:#fff;">{{ $auPayload['brand_name'] }}</span>
                @endif
            </a>
            <div class="au-nav-links">
                @foreach($auPayload['nav_links'] as $linkText)
                    @php
                        $slugTarget = match(strtolower($linkText)) {
                            'product', 'products', 'catalog' => '#aurora-catalog',
                            'contact' => '#aurora-contact',
                            default => '#aurora-catalog',
                        };
                    @endphp
                    <a href="{{ $slugTarget }}" class="au-nav-link">{{ $linkText }}</a>
                @endforeach
            </div>
        </div>

        <div class="au-nav-actions">
            <button type="button"
                    onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href='{{ route('cart.index') }}'; }"
                    aria-label="Open Bag"
                    style="padding:9px 14px;border-radius:999px;background:rgba(255,255,255,0.10);border:1px solid rgba(255,255,255,0.22);color:#fff;font-size:12px;font-weight:600;cursor:pointer;backdrop-filter:blur(8px);">
                Bag ({{ $bagCount }})
            </button>
            <a href="#aurora-contact" class="au-contact-pill">
                {{ $auSettings['nav_cta_label'] ?? 'Contact Us' }}
            </a>
        </div>
    </nav>

    {{-- Full-Bleed Ambient Video Hero (Exact Overlay Ratios & Bottom-Left / 24vh Anchor) --}}
    <section id="aurora-top" class="au-hero">
        <video style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;"
               src="{{ $auSettings['hero_video_url'] ?? '/themes/aurora/hero.mp4' }}"
               autoplay muted loop playsinline></video>
        <div style="position:absolute;inset:0;background:rgba(0,0,0,0.10);"></div>
        <div style="position:absolute;inset:0;background:linear-gradient(to bottom, rgba(0,0,0,0.13) 0%, transparent 22%, transparent 60%, rgba(0,0,0,0.19) 100%);"></div>
        <div style="position:absolute;inset:0;background:linear-gradient(to right, rgba(0,0,0,0.07) 0%, transparent 18%, transparent 82%, rgba(0,0,0,0.07) 100%);"></div>
        <div style="position:absolute;top:-14%;left:50%;transform:translateX(-50%);width:1000px;height:720px;background:radial-gradient(ellipse at 50% 30%, rgba(6,95,70,0.18) 0%, transparent 68%);pointer-events:none;"></div>

        <div class="au-hero-content">
            {{-- Inline Trusted-By Emerald Pill Badge --}}
            <div class="au-badge">
                <div style="display:flex;">
                    @for($i = 0; $i < 3; $i++)
                        <div style="width:22px;height:22px;border-radius:999px;background:linear-gradient(135deg, {{ $auAccent }}, #047857);border:2px solid rgba(10,20,16,0.9);margin-left:{{ $i === 0 ? '0px' : '-8px' }};"></div>
                    @endfor
                </div>
                <span style="font-size:12.5px;color:rgba(255,255,255,0.75);font-family:var(--au-font-body);">
                    {{ $auSettings['badge_prefix'] ?? "We're trusted by" }}
                    <strong style="color:#fff;font-weight:600;"> {{ $auSettings['badge_strong'] ?? 'teams worldwide' }}</strong>
                </span>
            </div>

            {{-- Exact Headline Typography --}}
            <h1 class="au-h1">
                {{ $auSettings['hero_title_line_1'] ?? 'Design That' }}<br />
                {{ $auSettings['hero_title_line_2'] ?? 'Lights the Way' }}
            </h1>

            <p class="au-sub">
                {{ $auSettings['hero_subtitle'] ?? 'Aurora helps modern brands craft interfaces that feel effortless and alive.' }}
            </p>

            {{-- Primary Pill CTA + Circular Play Trigger --}}
            <div class="au-cta-row">
                <a href="#aurora-catalog" class="au-btn-dark">
                    {{ $auSettings['primary_cta_label'] ?? 'Get Started' }}
                </a>
                <button type="button"
                        class="au-btn-play"
                        aria-label="Watch demo film"
                        onclick="document.getElementById('aurora-reel-modal').style.display='flex'; document.getElementById('aurora-reel-video').play();">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="#fff"><path d="M8 5v14l11-7z" /></svg>
                </button>
            </div>
        </div>

        {{-- Bottom-Left Social Stack --}}
        <div class="au-socials">
            @foreach($socials as $soc)
                <a href="{{ $soc['url'] }}" aria-label="{{ $soc['label'] }}" class="au-social-icon" target="_blank" rel="noopener">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="{{ $soc['path'] }}" /></svg>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Full Storefront Catalog Below the Fold --}}
    <section id="aurora-catalog" class="au-catalog">
        <div style="max-width:1280px;margin:0 auto;">
            <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:36px;">
                <div>
                    <div style="font-size:12px;font-weight:600;letter-spacing:0.16em;text-transform:uppercase;color:{{ $auAccent }};margin-bottom:8px;">
                        {{ $auPayload['brand_name'] }} · COLLECTION
                    </div>
                    <h2 style="font-family:var(--au-font-display);font-weight:500;font-size:clamp(1.75rem,3vw,2.5rem);color:#fff;margin:0;">
                        Featured Flagship Releases
                    </h2>
                </div>
                <span style="font-size:13px;color:rgba(255,255,255,0.55);">{{ count($auProducts) }} products curated</span>
            </div>

            <div class="au-grid">
                @foreach($auProducts as $item)
                    <article class="au-card">
                        <a href="{{ $item['url'] ?? '#' }}" style="aspect-ratio:4/3;background:#090c0b;display:block;overflow:hidden;position:relative;">
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" style="width:100%;height:100%;object-fit:cover;" loading="lazy" />
                            <span style="position:absolute;top:12px;left:12px;padding:4px 10px;border-radius:999px;background:rgba(0,0,0,0.62);border:1px solid rgba(255,255,255,0.14);font-size:10px;font-weight:600;letter-spacing:0.1em;color:{{ $auAccent }};">
                                {{ $item['badge'] }}
                            </span>
                        </a>
                        <div style="padding:18px;display:flex;flex-direction:column;gap:10px;flex:1;justify-content:space-between;">
                            <div>
                                <div style="font-size:11px;color:rgba(255,255,255,0.48);">{{ $item['category'] }}</div>
                                <a href="{{ $item['url'] ?? '#' }}" style="display:block;font-family:var(--au-font-display);font-size:16px;font-weight:500;color:#fff;text-decoration:none;margin-top:4px;">
                                    {{ $item['title'] }}
                                </a>
                            </div>
                            <div style="display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid rgba(255,255,255,0.08);">
                                <span style="font-size:15px;font-weight:600;color:#fff;">{{ $item['price_formatted'] }}</span>
                                @if(!empty($item['numeric_id']))
                                    <button type="button"
                                            onclick="if (typeof window.k71QuickAdd === 'function') { window.k71QuickAdd({{ $item['numeric_id'] }}, {{ $item['variant_id'] ? $item['variant_id'] : 'null' }}, this); }"
                                            style="padding:9px 16px;border-radius:999px;background:#fff;color:#111;border:0;font-size:12px;font-weight:600;cursor:pointer;">
                                        Add to Bag
                                    </button>
                                @else
                                    <button type="button"
                                            onclick="alert('Demo Preview Item — Activate Aurora on your store to sell your live K71 products.')"
                                            style="padding:9px 16px;border-radius:999px;background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.2);font-size:12px;font-weight:600;cursor:pointer;">
                                        Quick View
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Minimal Dark Horizon Contact Footer --}}
    <footer id="aurora-contact" style="background:#000;border-top:1px solid rgba(255,255,255,0.08);padding:44px 24px;">
        <div style="max-width:1280px;margin:0 auto;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:20px;">
            <div>
                <div style="font-family:var(--au-font-display);font-size:18px;font-weight:600;color:#fff;">{{ $auPayload['brand_name'] }}</div>
                <p style="font-size:13px;color:rgba(255,255,255,0.5);margin-top:4px;">
                    {{ $vendor?->city ? $vendor->city . ' · ' : '' }}Powered by K71 Storefront Engine
                </p>
            </div>
            <div style="display:flex;gap:18px;font-size:13px;color:rgba(255,255,255,0.7);">
                <a href="#aurora-top" style="color:inherit;text-decoration:none;">Top</a>
                <a href="#aurora-catalog" style="color:inherit;text-decoration:none;">Collection</a>
                <a href="{{ route('cart.index') }}" style="color:inherit;text-decoration:none;">Bag</a>
            </div>
        </div>
    </footer>

    {{-- Fullscreen Film Reel Modal --}}
    <div id="aurora-reel-modal"
         onclick="if (event.target === this) { this.style.display='none'; document.getElementById('aurora-reel-video').pause(); }"
         style="display:none;position:fixed;inset:0;z-index:100;background:rgba(0,0,0,0.9);backdrop-filter:blur(12px);align-items:center;justify-content:center;padding:24px;">
        <div style="position:relative;width:100%;max-width:960px;aspect-ratio:16/9;background:#000;border-radius:16px;overflow:hidden;border:1px solid rgba(255,255,255,0.18);">
            <video id="aurora-reel-video"
                   src="{{ $auSettings['hero_video_url'] ?? '/themes/aurora/hero.mp4' }}"
                   controls playsinline style="width:100%;height:100%;object-fit:cover;"></video>
            <button type="button"
                    onclick="document.getElementById('aurora-reel-modal').style.display='none'; document.getElementById('aurora-reel-video').pause();"
                    style="position:absolute;top:14px;right:14px;width:40px;height:40px;border-radius:999px;background:rgba(0,0,0,0.7);border:1px solid rgba(255,255,255,0.25);color:#fff;font-size:18px;cursor:pointer;">
                ×
            </button>
        </div>
    </div>
</div>
