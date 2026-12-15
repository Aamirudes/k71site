<header class="od-nav" aria-label="Primary Navigation">
    <div class="od-nav-left">
        <button type="button" class="od-nav-btn od-nav-menu-mobile" data-od-open-drawer aria-label="Open menu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35">
                <line x1="3" y1="7" x2="21" y2="7" />
                <line x1="3" y1="12" x2="21" y2="12" />
                <line x1="3" y1="17" x2="15" y2="17" />
            </svg>
        </button>
        <a href="#odaline-journal" class="od-nav-btn od-nav-link-desktop">{{ $odSettings['journal_label'] ?? 'JOURNAL' }}</a>
        <a href="#odaline-catalog" class="od-nav-btn od-nav-link-desktop">COLLECTION</a>
    </div>

    <div style="text-align:center;">
        <a href="#odaline-top" class="od-wordmark">{{ $odPayload['wordmark'] }}</a>
    </div>

    <div class="od-nav-right">
        @auth
            <a href="{{ route('orders.index') }}" class="od-nav-btn od-nav-link-desktop">ACCOUNT</a>
        @else
            <a href="{{ route('login') }}" class="od-nav-btn od-nav-link-desktop">SIGN IN</a>
        @endauth

        <a href="#odaline-catalog"
           class="od-nav-btn"
           aria-label="Search collection"
           onclick="setTimeout(() => document.querySelector('[data-od-archive-search]')?.focus(), 250)">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="11" cy="11" r="7" />
                <line x1="16.65" y1="16.65" x2="21" y2="21" />
            </svg>
        </a>

        <button type="button"
                class="od-nav-btn"
                aria-label="Open shopping bag"
                onclick="if (typeof window.openK71Cart === 'function') { window.openK71Cart(); } else { window.location.href = '{{ route('cart.index') }}'; }">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M6 7h12l1 13H5L6 7z" />
                <path d="M9 7a3 3 0 0 1 6 0" />
            </svg>
            <span class="hidden md:inline">BAG</span>
            <span data-od-bag-count>({{ $bagCount ?? 0 }})</span>
        </button>
    </div>
</header>

<!-- Mobile Slide Drawer -->
<div class="od-drawer-backdrop od-sheet-backdrop" data-od-drawer-backdrop></div>
<aside class="od-drawer" data-od-drawer aria-label="Mobile Store Menu">
    <div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:16px;border-bottom:1px solid var(--od-hairline);">
            <span class="od-wordmark" style="padding:0;">{{ $odPayload['wordmark'] }}</span>
            <button type="button" class="od-nav-btn" data-od-close-drawer aria-label="Close menu">✕</button>
        </div>
        <nav style="display:flex;flex-direction:column;gap:4px;margin-top:16px;">
            <a href="#odaline-top" class="od-nav-btn" style="justify-content:flex-start;" data-od-close-drawer>Runway Lookbook</a>
            <a href="#odaline-catalog" class="od-nav-btn" style="justify-content:flex-start;" data-od-close-drawer>Collection Archive</a>
            <a href="#odaline-journal" class="od-nav-btn" style="justify-content:flex-start;" data-od-close-drawer>{{ $odSettings['journal_label'] ?? 'JOURNAL' }}</a>
            @auth
                <a href="{{ route('orders.index') }}" class="od-nav-btn" style="justify-content:flex-start;">My Orders</a>
            @else
                <a href="{{ route('login') }}" class="od-nav-btn" style="justify-content:flex-start;">Sign In</a>
            @endauth
            <a href="{{ route('cart.index') }}" class="od-nav-btn" style="justify-content:flex-start;">Shopping Bag</a>
        </nav>
    </div>
    <div style="padding-top:16px;border-top:1px solid var(--od-hairline);font-size:10px;letter-spacing:0.16em;text-transform:uppercase;color:var(--od-muted);">
        {{ $odSettings['collection_kicker'] ?? 'SALT LINE' }} · {{ $odSettings['season_title'] ?? 'AUTUMN WINTER 2026' }}
    </div>
</aside>
