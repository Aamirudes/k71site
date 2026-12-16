@php
    if (!app()->bound('current_vendor')) {
        app()->instance('current_vendor', $vendor);
    }
    
    $storeCanonicalUrl = $vendor->storefront_url;
    $isServiceWebsite = $isServiceWebsite ?? $vendor->isServices();
    $config = $config ?? $vendor->getStorefrontConfig($isPreview ?? false);
    if ($isServiceWebsite && empty($providerSite)) {
        $providerSite = app(\App\Services\Services\ServiceWebsitePresenter::class)->build($vendor, $isPreview ?? false, $config);
    }
    $theme = $config['theme'] ?? [];
    $brand = $config['brand'] ?? [];
    
    $storeName = $brand['store_name'] ?? $vendor->shop_name;
    $storeLogo = $brand['logo_url'] ?? $vendor->logo_url;
    $storeBanner = $brand['banner_url'] ?? $vendor->banner_url;
    $storeDescription = $brand['description'] ?? $vendor->description ?? ($isServiceWebsite ? ($vendor->headline ?: 'Independent Professional Portfolio & Services') : 'Official verified flagship store on K71');

    $schemaType = $isServiceWebsite
        ? ((($vendor->provider_mode ?? 'individual') === 'agency') ? 'ProfessionalService' : 'Person')
        : 'Store';

    $storeSchema = [
        '@type' => $schemaType,
        'name' => $storeName,
        'url' => $storeCanonicalUrl,
        'description' => Str::limit(strip_tags($storeDescription), 250),
    ];
    if (!$isServiceWebsite || !empty($providerSite['contact']['show_phone'])) {
        if ($vendor->contact_phone) {
            $storeSchema['telephone'] = $vendor->contact_phone;
        }
    }
    if (!$isServiceWebsite) {
        $storeSchema['parentOrganization'] = [
            '@type' => 'Organization',
            'name' => config('marketplace.name', 'K71'),
            'url' => url('/'),
        ];
    }
    if ($storeLogo) {
        $storeSchema['image'] = $storeLogo;
        $storeSchema['logo'] = $storeLogo;
    } elseif ($storeBanner) {
        $storeSchema['image'] = $storeBanner;
    }

    $storeBreadcrumb = [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $isServiceWebsite ? 'K71 Services' : 'Stores', 'item' => $isServiceWebsite ? route('services.index') : route('catalog.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $storeName, 'item' => $storeCanonicalUrl],
        ],
    ];

    $storeSchemaJson = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $storeSchema,
            $storeBreadcrumb,
        ],
    ];

    $rawKey = strtolower(trim((string) ($config['theme_id'] ?? $config['preset'] ?? 'velora')));
    $marketplaceService = app(\App\Services\Storefront\ThemeMarketplaceService::class);
    $marketplaceRegistry = app(\App\Services\Storefront\ThemeMarketplaceRegistry::class);
    $resolvedMarketplaceId = (!empty($previewThemeOverride) && $marketplaceRegistry->isNewTheme($previewThemeOverride))
        ? strtolower($previewThemeOverride)
        : $marketplaceService->resolvePublicThemeId($vendor);
    $isMarketplaceTheme = $marketplaceRegistry->isNewTheme($resolvedMarketplaceId)
        && view()->exists('storefront.themes.' . $resolvedMarketplaceId . '.home');

    if ($isMarketplaceTheme) {
        $presetKey = $resolvedMarketplaceId;
        $presetView = 'storefront.themes.' . $resolvedMarketplaceId . '.home';
    } else {
        $presetKey = app(\App\Services\Storefront\StorefrontPresetService::class)->normalizePresetKeyForVendor($rawKey, $vendor);
        $presetView = 'storefront.presets.' . $presetKey;
        if (!view()->exists($presetView)) {
            $presetView = 'storefront.presets.velora';
        }
    }

    // Google Fonts selection
    $headingFont = $theme['font_heading'] ?? 'Playfair Display';
    $bodyFont = $theme['font_body'] ?? 'Inter';
    $headingWeights = $headingFont === 'Cormorant Garamond' ? '300;400;500;600;700' : '400;600;700;800;900';
    $fontsQuery = str_replace(' ', '+', $headingFont) . ':wght@' . $headingWeights;
    if ($bodyFont !== $headingFont && $bodyFont !== 'Switzer') {
        $fontsQuery .= '&family=' . str_replace(' ', '+', $bodyFont) . ':wght@300;400;500;600;700';
    }
@endphp

<x-layouts.public 
    :title="$storeName" 
    :canonicalUrl="$storeCanonicalUrl"
    :metaDescription="Str::limit(strip_tags($storeDescription), 160)" 
    :ogImage="$storeBanner ?: $storeLogo"
    :schemaJson="$storeSchemaJson"
    :fullWidth="true"
    :hideMainHeader="true"
    :hideFooter="true"
>
    <!-- Dynamic Google Fonts Preload for Signature Presets -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if($presetKey === 'kinetic')
        <link rel="preconnect" href="https://api.fontshare.com" crossorigin>
        <link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=switzer@300,400,500,600,700,800&display=swap">
    @endif
    <link href="https://fonts.googleapis.com/css2?family={{ $fontsQuery }}&family=Space+Grotesk:wght@400;600;700&family=Syne:wght@700;800;900&family=Fraunces:ital,opsz,wght@0,9..144,600;0,9..144,800;1,9..144,400&family=Plus+Jakarta+Sans:wght@500;700;800&family=Outfit:wght@400;500;600;700&family=Cinzel:wght@600;700;800;900&family=Bodoni+Moda:ital,opsz,wght@0,6..96,600;0,6..96,800;0,6..96,900;1,6..96,600&family=Chakra+Petch:wght@500;700;800&family=Prata&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;0,700;1,300&display=swap" rel="stylesheet">

    @php
        $isDarkPreset = in_array($presetKey, ['orbit', 'noire', 'nexus', 'elysium', 'kinetic']) || !empty($theme['dark_mode']);
        $isKineticPreset = $presetKey === 'kinetic';
        $defaultSfBg = $isKineticPreset ? '#000000' : ($isDarkPreset ? '#050711' : '#fafaf9');
        $defaultSfText = $isKineticPreset ? '#EFE9F2' : ($isDarkPreset ? '#f8fafc' : '#18181b');
        $defaultSfSurface = $isKineticPreset ? '#121216' : ($isDarkPreset ? '#0c1228' : '#ffffff');
    @endphp

    <script>
        (function() {
            if ({{ $isDarkPreset ? 'true' : 'false' }}) {
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
            }
        })();
    </script>

    <!-- Storefront CSS Theme Variables -->
    <style>
        :root {
            --sf-primary: {{ $theme['primary_color'] ?? ($isKineticPreset ? '#EFE9F2' : ($isDarkPreset ? '#ffffff' : '#18181b')) }};
            --sf-secondary: {{ $theme['secondary_color'] ?? ($isDarkPreset ? '#94a3b8' : '#71717a') }};
            --sf-accent: {{ $theme['accent_color'] ?? ($isKineticPreset ? '#ECD2F3' : ($isDarkPreset ? '#38bdf8' : '#c59b27')) }};
            --sf-bg: {{ $isKineticPreset ? '#000000' : ($isDarkPreset ? '#050711' : ($theme['bg_color'] ?? $defaultSfBg)) }};
            --sf-surface: {{ $isKineticPreset ? '#121216' : ($isDarkPreset ? '#0c1228' : ($theme['surface_color'] ?? $defaultSfSurface)) }};
            --sf-text: {{ $isKineticPreset ? '#EFE9F2' : ($isDarkPreset ? '#f8fafc' : ($theme['text_color'] ?? $defaultSfText)) }};
            --sf-font-heading: '{{ $headingFont }}', serif, sans-serif;
            --sf-font-body: '{{ $bodyFont }}', system-ui, -apple-system, sans-serif;
        }

        body {
            background-color: var(--sf-bg) !important;
            color: var(--sf-text) !important;
        }

        .font-heading {
            font-family: var(--sf-font-heading);
        }
        .font-body {
            font-family: var(--sf-font-body);
        }

        /* Editor Section Selection Highlight Outline */
        [data-section-id] {
            position: relative;
            transition: outline 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        body.is-editor-mode [data-section-id]:hover {
            outline: 2px dashed rgba(59, 130, 246, 0.5);
            outline-offset: -2px;
            cursor: pointer;
        }
        body.is-editor-mode [data-section-id].editor-selected-section {
            outline: 3px solid #3b82f6 !important;
            outline-offset: -3px;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.25);
        }
    </style>

    {{-- Render the active Signature Preset --}}
    @include($presetView)

    @if(empty($isServiceWebsite))
        {{-- Interactive Glassmorphic Cart Popup Drawer --}}
        @include('storefront.sections.cart_popup')
    @endif

    {{-- Dynamic Social Media Float Dock (WhatsApp & Instagram) --}}
    @include('storefront.sections.social_floating_bar')

    @if(empty($isServiceWebsite))
    <!-- K71 Unified Cart Integration & Quick Add Bridge -->
    <div id="quick-cart-toast" 
         class="fixed bottom-6 right-6 z-50 transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none bg-stone-900 text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-3 text-xs font-semibold">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
        <span id="quick-cart-toast-msg">Added to bag</span>
    </div>

    <script>
        // High-Performance Quick Add to Bag Bridge (Subdomain Same-Origin Aware)
        window.quickAddToCart = function(productId, variantId, btnElement) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const toast = document.getElementById('quick-cart-toast');
            const toastMsg = document.getElementById('quick-cart-toast-msg');

            let origHtml = null;
            if (btnElement && btnElement instanceof HTMLElement) {
                origHtml = btnElement.innerHTML;
                btnElement.disabled = true;
                btnElement.innerHTML = '<span class="inline-block animate-spin mr-1">↻</span> Adding...';
            }

            // Always use relative /cart/add to maintain same-origin session on vendor subdomains
            fetch('/cart/add', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    product_id: productId,
                    variant_id: variantId || null,
                    quantity: 1
                })
            })
            .then(res => res.json())
            .then(data => {
                if (btnElement && origHtml) {
                    btnElement.innerHTML = '✓ Added';
                    setTimeout(() => {
                        btnElement.innerHTML = origHtml;
                        btnElement.disabled = false;
                    }, 1600);
                }

                if (data.status === 'success' || data.success) {
                    const newCount = data.cart_count || 1;
                    
                    // Update all badge elements across header and UI
                    document.querySelectorAll('#cart-counter-badge, .cart-counter-badge, .k71-cart-badge').forEach(b => {
                        b.textContent = newCount;
                        b.classList.remove('scale-0', 'hidden');
                        b.classList.add('scale-100');
                    });

                    // Toast notification
                    if (toast && toastMsg) {
                        toastMsg.textContent = '✓ Added to your boutique bag';
                        toast.classList.remove('translate-y-20', 'opacity-0');
                        toast.classList.add('translate-y-0', 'opacity-100');
                        setTimeout(() => {
                            toast.classList.remove('translate-y-0', 'opacity-100');
                            toast.classList.add('translate-y-20', 'opacity-0');
                        }, 2200);
                    }

                    // Refresh and open popup cart drawer instantly
                    window.dispatchEvent(new CustomEvent('cart-updated'));
                    window.dispatchEvent(new CustomEvent('open-mini-cart'));
                    if (typeof window.refreshK71Cart === 'function') {
                        window.refreshK71Cart();
                    }
                    if (typeof window.openK71Cart === 'function') {
                        window.openK71Cart();
                    }
                } else {
                    alert(data.message || 'Could not add item to bag.');
                }
            })
            .catch(err => {
                console.warn('Quick cart issue, falling back to full cart:', err);
                if (btnElement && origHtml) {
                    btnElement.innerHTML = origHtml;
                    btnElement.disabled = false;
                }
                window.location.href = '/cart';
            });
        };
    </script>
    @endif

    <script>

        // Visual Editor Real-time Bridge (if loaded inside editor iframe)
        if (window.parent && window.parent !== window) {
            document.body.classList.add('is-editor-mode');

            // Listen for editor events
            window.addEventListener('message', function(event) {
                if (!event.data || typeof event.data !== 'object') return;

                if (event.data.action === 'highlight_section') {
                    const secId = event.data.sectionId;
                    document.querySelectorAll('.editor-selected-section').forEach(el => el.classList.remove('editor-selected-section'));
                    
                    const target = document.querySelector(`[data-section-id="${secId}"]`) || document.getElementById(secId);
                    if (target) {
                        target.classList.add('editor-selected-section');
                        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }

                if (event.data.action === 'update_theme') {
                    const t = event.data.theme;
                    if (t) {
                        if (t.primary_color) document.documentElement.style.setProperty('--sf-primary', t.primary_color);
                        if (t.accent_color) document.documentElement.style.setProperty('--sf-accent', t.accent_color);
                        if (t.bg_color) document.documentElement.style.setProperty('--sf-bg', t.bg_color);
                        if (t.surface_color) document.documentElement.style.setProperty('--sf-surface', t.surface_color);
                        if (t.text_color) document.documentElement.style.setProperty('--sf-text', t.text_color);
                    }
                }
            });

            // Notify parent when a section is clicked in the canvas
            document.addEventListener('click', function(e) {
                const secEl = e.target.closest('[data-section-id]');
                if (secEl) {
                    const secId = secEl.getAttribute('data-section-id');
                    window.parent.postMessage({
                        action: 'section_clicked',
                        sectionId: secId
                    }, '*');
                }
            }, true);
        }
    </script>
</x-layouts.public>
