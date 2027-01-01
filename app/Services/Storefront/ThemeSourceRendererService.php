<?php

namespace App\Services\Storefront;

use App\Models\Product;
use App\Models\StorefrontTheme;
use App\Models\Vendor;
use App\Models\VendorBusinessItem;
use App\Models\VendorPortfolioItem;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class ThemeSourceRendererService
{
    /**
     * Original demo brand wordmarks inside each bundled fashion/clothes HTML file.
     * Used only for safe, non-destructive in-place brand/logo replacement.
     */
    public const ORIGINAL_BRAND_TOKENS = [
        'boutique-rail.html' => 'MAISON VERREL',
        'clothes-rail.html' => 'HINA',
        'clothing-rail.html' => 'Offcut',
        'dress-rail.html' => 'PERLÉ',
        'jacket-try-on.html' => 'VESTRA',
        'kids-store.html' => 'BUNTO°',
        'knitwear.html' => 'Ravel',
        'lookbook.html' => 'OBVERSE',
        'mitten-shop.html' => 'MittMachine',
        'outfit-carousel.html' => 'Runway',
        'rain-gear.html' => 'MONS',
        'runway-look.html' => 'Night ’26 Shell',
        'streetwear-drop-landing.html' => 'Kerbside',
        'vell-lookbook.html' => 'Maison Vell',
        'virtual-fitting (1).html' => 'ORREL',
        'virtual-fitting.html' => 'VirtualFit',
        'workwear-store.html' => 'TARROW',
    ];

    public function __construct(
        protected ThemeEditorSchemaService $schemaService
    ) {}

    public function resolveSourcePath(StorefrontTheme|string $themeOrId): ?string
    {
        $themeId = $themeOrId instanceof StorefrontTheme ? $themeOrId->theme_id : (string) $themeOrId;
        $safe = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim($themeId)));
        if ($safe !== '') {
            $stored = storage_path('app/' . ThemeSourceImportService::STORAGE_ROOT . '/' . $safe . '/index.html');
            if (File::isFile($stored)) {
                return $stored;
            }
        }
        if ($themeOrId instanceof StorefrontTheme && $themeOrId->source_filename) {
            $bundled = base_path('themes/_html_sources/' . basename($themeOrId->source_filename));
            if (File::isFile($bundled)) {
                return $bundled;
            }
        }
        return null;
    }

    public function sourceFileExists(string $themeId): bool
    {
        return $this->resolveSourcePath($themeId) !== null;
    }

    public function renderResponse(
        StorefrontTheme $theme,
        ?Vendor $vendor = null,
        array $rawConfig = [],
        bool $isPreview = true
    ): Response {
        $file = $this->resolveSourcePath($theme);

        if (!$file || !File::isFile($file)) {
            abort(404, 'Theme source file is missing from storage.');
        }

        $html = (string) File::get($file);
        $cfg = $this->schemaService->sanitizeConfig($rawConfig);
        $origBrand = self::ORIGINAL_BRAND_TOKENS[$theme->source_filename ?? ''] ?? '';

        // Apply SEO title/favicon safely if configured
        if ($cfg['seo_title'] !== '' || $cfg['brand_name'] !== '') {
            $newTitle = e($cfg['seo_title'] ?: ($cfg['brand_name'] . ($cfg['brand_tagline'] ? ' — ' . $cfg['brand_tagline'] : '')));
            $html = preg_replace('/<title[^>]*>.*?<\/title>/is', '<title>' . $newTitle . '</title>', $html, 1) ?? $html;
        }
        if ($cfg['favicon_url'] !== '') {
            $fav = '<link rel="icon" href="' . e($cfg['favicon_url']) . '">';
            $html = preg_replace('/<\/head>/i', $fav . '</head>', $html, 1) ?? $html;
        }

        // Load real K71 platform data ONLY for the authorized vendor
        $productsPayload = [];
        $portfolioPayload = [];
        $businessPayload = [];
        $storeMeta = [
            'name' => $cfg['brand_name'] ?: ($vendor?->shop_name ?: $theme->name),
            'tagline' => $cfg['brand_tagline'] ?: ($vendor?->tagline ?? ''),
            'origBrand' => $origBrand,
            'isPreview' => $isPreview,
            'mainCategory' => $theme->main_category_slug ?: 'ecommerce-stores',
            'storeUrl' => $vendor ? route('storefront.show', $vendor->slug) : '#',
            'cartUrl' => route('cart.index'),
            'cartAddUrl' => route('cart.add'),
            'enquireUrl' => $vendor ? route('storefront.enquire', $vendor->slug) : '',
            'csrf' => $isPreview ? '' : csrf_token(),
        ];

        if ($vendor) {
            $taggedIndex = [];
            $taggedOrder = [];
            foreach ($cfg['tagged_products'] ?? [] as $pos => $tRow) {
                $pid = (int) ($tRow['product_id'] ?? 0);
                if ($pid > 0) {
                    $taggedIndex[$pid] = (string) ($tRow['badge'] ?? '');
                    $taggedOrder[$pid] = $pos;
                }
            }

            $allVendorProducts = Product::with(['images', 'variants', 'category'])
                ->where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->latest()
                ->take(60)
                ->get();

            // Put vendor-tagged products first in their exact chosen order
            $sortedProducts = $allVendorProducts->sortBy(function (Product $p) use ($taggedOrder) {
                return array_key_exists($p->id, $taggedOrder) ? $taggedOrder[$p->id] : (1000 + $p->id);
            })->values()->take(24);

            $productsPayload = $sortedProducts->map(function (Product $p) use ($vendor, $taggedIndex) {
                $imgPath = $p->images->first()?->path ?? null;
                $imgUrl = $imgPath ? format_image_url($imgPath) : asset('images/product-placeholder.svg');
                $firstAvail = $p->variants->firstWhere('stock', '>', 0) ?: $p->variants->first();
                $paise = (int) (($firstAvail && $firstAvail->price_override > 0) ? $firstAvail->price_override : ($p->base_price ?? 0));
                $inStock = $p->variants->isNotEmpty()
                    ? $p->variants->sum('stock') > 0
                    : ((int) ($p->total_stock ?? 0) > 0 || $p->total_stock === null);

                return [
                    'id' => $p->id,
                    'variant_id' => $firstAvail?->id,
                    'title' => (string) $p->title,
                    'slug' => (string) $p->slug,
                    'category' => (string) ($p->category?->name ?? 'Collection'),
                    'badge' => array_key_exists($p->id, $taggedIndex) ? $taggedIndex[$p->id] : '',
                    'is_tagged' => array_key_exists($p->id, $taggedIndex),
                    'price_inr' => round($paise / 100, 0),
                    'image' => $imgUrl,
                    'url' => route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]),
                    'in_stock' => $inStock,
                ];
            })->all();

            $portfolioPayload = VendorPortfolioItem::where('vendor_id', $vendor->id)
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->take(12)
                ->get()
                ->map(fn (VendorPortfolioItem $item) => [
                    'title' => $item->title,
                    'category' => $item->category,
                    'client' => $item->client_name,
                    'year' => $item->year,
                    'summary' => $item->summary,
                    'cover' => $item->cover_image,
                    'url' => $item->external_url ?: route('storefront.portfolio.show', ['slug' => $vendor->slug, 'projectSlug' => $item->slug]),
                ])
                ->all();

            $businessPayload = VendorBusinessItem::where('vendor_id', $vendor->id)
                ->where('is_published', true)
                ->orderBy('sort_order')
                ->take(16)
                ->get()
                ->map(fn (VendorBusinessItem $item) => [
                    'type' => $item->type,
                    'title' => $item->title,
                    'subtitle' => $item->subtitle,
                    'description' => $item->description,
                    'image' => $item->image_url,
                ])
                ->all();
        }

        // Build non-destructive CSS customization layer + in-place brand/logo/text/product runtime
        $overlay = $this->buildSafeOverlay($cfg, $storeMeta, $productsPayload, $portfolioPayload, $businessPayload);

        if (stripos($html, '</body>') !== false) {
            $html = preg_replace('/<\/body>/i', $overlay . '</body>', $html, 1) ?? ($html . $overlay);
        } else {
            $html .= $overlay;
        }

        // Inject font stylesheet if vendor selected custom heading/body font
        $fonts = array_unique(array_filter([$cfg['heading_font'], $cfg['body_font']]));
        if (!empty($fonts)) {
            $families = implode('&', array_map(fn ($f) => 'family=' . urlencode($f) . ':wght@400;500;600;700', $fonts));
            $fontLinks = '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . $families . '&display=swap">';
            $html = preg_replace('/<\/head>/i', $fontLinks . '</head>', $html, 1) ?? $html;
        }

        $response = response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', $isPreview ? 'noindex, nofollow' : 'index, follow');
        $response->headers->set('Cache-Control', $isPreview ? 'no-store, no-cache, must-revalidate, max-age=0' : 'public, max-age=120');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        return $response;
    }

    protected function buildSafeOverlay(
        array $cfg,
        array $storeMeta,
        array $products,
        array $portfolio,
        array $business
    ): string {
        $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
        $dataJson = json_encode([
            'cfg' => $cfg,
            'store' => $storeMeta,
            'products' => $products,
            'portfolio' => $portfolio,
            'business' => $business,
        ], $jsonFlags);

        $cssRules = [];
        if ($cfg['primary_color'] !== '') {
            $cssRules[] = ":root{--k71-accent:{$cfg['primary_color']};--accent:{$cfg['primary_color']};}";
        }
        if ($cfg['background_color'] !== '') {
            $cssRules[] = "html,body{background-color:{$cfg['background_color']} !important;}";
        }
        if ($cfg['text_color'] !== '') {
            $cssRules[] = "body{color:{$cfg['text_color']} !important;}";
        }
        if ($cfg['heading_font'] !== '') {
            $hf = addslashes($cfg['heading_font']);
            $cssRules[] = "h1,h2,h3,h4{font-family:'{$hf}',system-ui,sans-serif !important;}";
        }
        if ($cfg['body_font'] !== '') {
            $bf = addslashes($cfg['body_font']);
            $cssRules[] = "body,p,a,button,input{font-family:'{$bf}',system-ui,sans-serif;}";
        }
        if ($cfg['appearance_mode'] === 'dark') {
            $cssRules[] = "html{color-scheme:dark;filter:none;}";
        } elseif ($cfg['appearance_mode'] === 'light') {
            $cssRules[] = "html{color-scheme:light;}";
        }
        if ($cfg['reduced_motion'] || $cfg['animation_intensity'] === 'reduced') {
            $cssRules[] = "*,*::before,*::after{animation-duration:0.001ms !important;transition-duration:0.001ms !important;scroll-behavior:auto !important;}";
        }
        $customCss = implode("\n", $cssRules);

        return <<<HTML
<style id="k71-theme-runtime-css">
{$customCss}
.k71-logo-img{width:auto;max-width:220px;object-fit:contain;display:inline-block;vertical-align:middle;border:0}
#k71-ann{position:fixed;top:0;left:0;right:0;z-index:2147483000;background:#0a0a0a;color:#fff;font:600 12px/1.4 Inter,system-ui,sans-serif;text-align:center;padding:8px 14px;letter-spacing:.02em}
#k71-ann a{color:#fff;text-decoration:underline;margin-left:8px}
#k71-dock-btn{position:fixed;bottom:18px;z-index:2147483001;display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:999px;border:1px solid rgba(255,255,255,.22);background:rgba(12,12,14,.92);color:#fff;font:700 12px/1 Inter,system-ui,sans-serif;letter-spacing:.04em;text-transform:uppercase;cursor:pointer;box-shadow:0 14px 36px rgba(0,0,0,.35);backdrop-filter:blur(12px);transition:transform .2s ease}
#k71-dock-btn:hover{transform:translateY(-2px)}
#k71-dock-panel{position:fixed;bottom:70px;z-index:2147483002;width:min(410px,calc(100vw - 24px));max-height:74vh;overflow:auto;background:#fff;color:#0a0a0a;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.32);border:1px solid rgba(0,0,0,.08);font:14px/1.45 Inter,system-ui,sans-serif;padding:18px;display:none}
#k71-dock-panel.open{display:block}
.k71-dp-hdr{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:1px solid #ececec;margin-bottom:12px}
.k71-dp-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px}
.k71-dp-tag{border:1px solid #e2e2e2;background:#f7f7f7;color:#111;border-radius:999px;padding:5px 11px;font:700 10px/1 Inter,system-ui,sans-serif;letter-spacing:.05em;text-transform:uppercase;cursor:pointer}
.k71-dp-tag.on{background:#0a0a0a;color:#fff;border-color:#0a0a0a}
.k71-dp-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.k71-dp-card{position:relative;display:flex;flex-direction:column;text-decoration:none;color:inherit;border:1px solid #ececec;border-radius:12px;overflow:hidden;background:#fafafa}
.k71-dp-card img{width:100%;aspect-ratio:1/1;object-fit:cover;display:block;background:#f0f0f0}
.k71-dp-badge{position:absolute;top:7px;left:7px;background:#0a0a0a;color:#fff;font:800 9px/1 Inter,system-ui,sans-serif;letter-spacing:.06em;text-transform:uppercase;padding:4px 7px;border-radius:999px}
.k71-dp-card .meta{padding:8px;font-size:12px;display:flex;flex-direction:column;gap:4px;flex:1}
.k71-dp-add{margin-top:auto;width:100%;padding:6px 8px;border-radius:8px;border:1px solid #0a0a0a;background:#0a0a0a;color:#fff;font:700 10px/1 Inter,system-ui,sans-serif;letter-spacing:.04em;text-transform:uppercase;cursor:pointer}
.k71-dp-list{display:grid;gap:10px}
.k71-dp-row{padding:10px 12px;border:1px solid #ececec;border-radius:12px;background:#fafafa}
.k71-dp-cta{display:inline-flex;align-items:center;justify-content:center;padding:10px 14px;border-radius:999px;background:#0a0a0a;color:#fff;text-decoration:none;font:700 12px/1 Inter,system-ui,sans-serif;border:0;cursor:pointer}
</style>
<script id="k71-theme-runtime-data" type="application/json">{$dataJson}</script>
<script id="k71-theme-runtime-js">
(function(){
  try {
    var raw = document.getElementById('k71-theme-runtime-data');
    if (!raw) return;
    var data = JSON.parse(raw.textContent || '{}');
    var c = data.cfg || {}, s = data.store || {};
    var esc = function(v){ var d = document.createElement('div'); d.textContent = String(v == null ? '' : v); return d.innerHTML; };

    // 1. Safe text-node replacer (never touches <script>, <style>, <noscript>, <svg> attrs)
    function replaceVisibleText(findText, replText) {
      if (!findText || findText === replText) return;
      var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
        acceptNode: function(node) {
          var p = node.parentNode;
          if (!p) return NodeFilter.FILTER_REJECT;
          var tag = (p.tagName || '').toUpperCase();
          if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'TEXTAREA') return NodeFilter.FILTER_REJECT;
          if (p.closest && p.closest('#k71-dock-panel,#k71-dock-btn,#k71-ann')) return NodeFilter.FILTER_REJECT;
          return node.nodeValue && node.nodeValue.toLowerCase().indexOf(findText.toLowerCase()) !== -1
            ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_SKIP;
        }
      });
      var nodes = [], n;
      while ((n = walker.nextNode())) nodes.push(n);
      var lowerFind = findText.toLowerCase();
      nodes.forEach(function(tn){
        var src = tn.nodeValue || '';
        var low = src.toLowerCase();
        var out = '', idx = 0, hit;
        while ((hit = low.indexOf(lowerFind, idx)) !== -1) {
          out += src.slice(idx, hit) + replText;
          idx = hit + findText.length;
        }
        tn.nodeValue = out + src.slice(idx);
      });
    }

    // 2. Non-destructive Logo image OR brand wordmark swap
    var logoH = Math.max(18, Math.min(76, Number(c.logo_height || 32)));
    var brandLabel = c.brand_name || s.name || '';
    var brandSelectors = '.logo,.brand,.wordmark,.site-logo,.nav-logo,.nav-brand,.header-logo,.hdr-brand,.logo-text,.brand-mark,[class*="wordmark"],[class*="logo"]';
    if (c.logo_url) {
      var targets = document.querySelectorAll('header ' + brandSelectors + ', nav ' + brandSelectors + ', ' + brandSelectors);
      var appliedLogo = false;
      for (var i = 0; i < targets.length; i++) {
        var el = targets[i];
        if (el.closest && el.closest('#k71-dock-panel,#k71-dock-btn,#k71-ann')) continue;
        if (el.tagName === 'IMG') {
          el.src = c.logo_url;
          el.alt = brandLabel || 'Store Logo';
          el.style.height = logoH + 'px';
          el.style.width = 'auto';
          el.style.objectFit = 'contain';
          appliedLogo = true;
          break;
        }
        if ((el.textContent || '').trim().length <= 40) {
          el.innerHTML = '<img class="k71-logo-img" src="' + esc(c.logo_url) + '" alt="' + esc(brandLabel || 'Store Logo') + '" style="height:' + logoH + 'px">';
          appliedLogo = true;
          break;
        }
      }
      if (!appliedLogo && brandLabel && s.origBrand) {
        replaceVisibleText(s.origBrand, brandLabel);
      }
    } else if (c.brand_name && s.origBrand) {
      replaceVisibleText(s.origBrand, c.brand_name);
    }

    // 3. Vendor's custom Find -> Replace text pairs
    if (Array.isArray(c.text_replacements)) {
      c.text_replacements.forEach(function(pair){
        if (pair && pair.find) replaceVisibleText(String(pair.find), String(pair.replace || ''));
      });
    }

    // 4. Optional Announcement bar & hero/CTA overrides
    if (c.announcement_enabled && c.announcement_text) {
      var bar = document.createElement('div');
      bar.id = 'k71-ann';
      bar.innerHTML = esc(c.announcement_text) + (c.announcement_link ? ' <a href="' + esc(c.announcement_link) + '" target="_top">View →</a>' : '');
      document.body.appendChild(bar);
    }
    if (c.hero_headline_override) {
      var h1 = document.querySelector('h1');
      if (h1) h1.textContent = c.hero_headline_override;
    }
    if (c.hero_subcopy_override) {
      var sub = document.querySelector('main p, header p, .hero p, section p');
      if (sub) sub.textContent = c.hero_subcopy_override;
    }
    if (c.cta_label_override) {
      var cta = document.querySelector('main a[class*="btn"], main button[class*="cta"], .hero a, .cta, [class*="cta-btn"]');
      if (cta) {
        cta.textContent = c.cta_label_override;
        if (c.cta_url_override && cta.tagName === 'A') cta.setAttribute('href', c.cta_url_override);
      }
    }

    // 5. Interactive K71 Shop & Tagged Products Dock
    if (c.show_k71_dock !== false) {
      var side = c.dock_position === 'bottom-left' ? 'left:18px;' : 'right:18px;';
      var btn = document.createElement('button');
      btn.id = 'k71-dock-btn';
      btn.type = 'button';
      btn.setAttribute('style', side + (c.primary_color ? 'border-color:' + esc(c.primary_color) + ';' : ''));
      var label = s.mainCategory === 'portfolio-gallery' ? (c.portfolio_heading || 'Selected Works') : (s.mainCategory === 'business-corporate' ? 'Services & Contact' : (c.catalog_heading || 'Shop Collection'));
      var taggedCount = (data.products || []).filter(function(p){ return p.is_tagged; }).length;
      btn.textContent = '◈ ' + label + (taggedCount ? ' (' + taggedCount + ')' : '');

      var panel = document.createElement('div');
      panel.id = 'k71-dock-panel';
      panel.setAttribute('style', side);

      function renderProducts(filterTag) {
        var list = (data.products || []).filter(function(p){
          if (!filterTag || filterTag === '__all') return true;
          if (filterTag === '__tagged') return !!p.is_tagged;
          return (p.badge || '').toLowerCase() === filterTag.toLowerCase();
        });
        if (!list.length) {
          return '<p style="font-size:13px;color:#555;margin:0 0 12px;">No matching products yet. Tag products inside the Theme Studio to showcase them here.</p>';
        }
        return '<div class="k71-dp-grid">' + list.slice(0, 12).map(function(p){
          var badgeHtml = p.badge ? '<span class="k71-dp-badge" style="' + (c.primary_color ? 'background:' + esc(c.primary_color) + ';' : '') + '">' + esc(p.badge) + '</span>' : '';
          var addBtn = (!s.isPreview && c.show_quick_buy !== false && p.in_stock && s.cartAddUrl)
            ? '<button type="button" class="k71-dp-add" data-k71-add="' + esc(p.id) + '" data-k71-var="' + esc(p.variant_id || '') + '" style="' + (c.primary_color ? 'background:' + esc(c.primary_color) + ';border-color:' + esc(c.primary_color) + ';' : '') + '">Add to Bag</button>'
            : '';
          return '<div class="k71-dp-card">'
            + badgeHtml
            + '<a href="' + esc(p.url) + '" target="_top"><img src="' + esc(p.image) + '" alt="' + esc(p.title) + '"></a>'
            + '<div class="meta">'
            + '<a href="' + esc(p.url) + '" target="_top" style="font-weight:700;color:inherit;text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(p.title) + '</a>'
            + (c.show_prices !== false ? '<div style="font-weight:800;">₹' + esc(p.price_inr) + '</div>' : '')
            + addBtn
            + '</div></div>';
        }).join('') + '</div>';
      }

      var headerLogo = c.logo_url
        ? '<img src="' + esc(c.logo_url) + '" alt="' + esc(brandLabel) + '" style="height:26px;width:auto;max-width:140px;object-fit:contain;display:block;">'
        : '<strong style="font-size:15px;">' + esc(brandLabel || 'K71 Store') + '</strong>';
      var taglineHtml = s.tagline ? '<div style="font-size:11px;color:#666;margin-top:2px;">' + esc(s.tagline) + '</div>' : (s.isPreview ? '<div style="font-size:11px;color:#666;">Live Store Preview</div>' : '');

      var html = '<div class="k71-dp-hdr"><div>' + headerLogo + taglineHtml + '</div><button type="button" id="k71-dock-close" style="border:0;background:#f2f2f2;width:28px;height:28px;border-radius:999px;cursor:pointer;font-weight:700;">×</button></div>';

      if ((data.products || []).length) {
        var uniqueBadges = [];
        (data.products || []).forEach(function(p){ if (p.badge && uniqueBadges.indexOf(p.badge) === -1) uniqueBadges.push(p.badge); });
        if (uniqueBadges.length || taggedCount) {
          html += '<div class="k71-dp-tags"><button type="button" class="k71-dp-tag on" data-k71-filter="__all">All</button>';
          if (taggedCount) html += '<button type="button" class="k71-dp-tag" data-k71-filter="__tagged">Featured (' + taggedCount + ')</button>';
          uniqueBadges.forEach(function(b){ html += '<button type="button" class="k71-dp-tag" data-k71-filter="' + esc(b) + '">' + esc(b) + '</button>'; });
          html += '</div>';
        }
        html += '<div id="k71-dp-products-wrap">' + renderProducts('__all') + '</div>';
      } else {
        html += '<p style="font-size:13px;color:#555;margin:0 0 12px;">Add products in your Vendor Dashboard and tag them in the Theme Studio to display your live catalog here.</p>';
      }

      html += '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">';
      if (c.whatsapp_number) {
        html += '<a class="k71-dp-cta" href="https://wa.me/' + esc(c.whatsapp_number) + '" target="_blank" rel="noopener">WhatsApp</a>';
      }
      if (c.contact_email) {
        html += '<a class="k71-dp-cta" style="background:#f1f1f1;color:#111;" href="mailto:' + esc(c.contact_email) + '">Email</a>';
      }
      if (!s.isPreview && s.mainCategory === 'ecommerce-stores') {
        html += '<a class="k71-dp-cta" style="background:' + esc(c.primary_color || '#111') + ';" href="' + esc(s.cartUrl || '/cart') + '" target="_top">View Cart</a>';
      }
      html += '</div>';
      if (c.footer_note) {
        html += '<div style="margin-top:10px;font-size:11px;color:#777;">' + esc(c.footer_note) + '</div>';
      }

      panel.innerHTML = html;
      btn.addEventListener('click', function(){ panel.classList.toggle('open'); });
      panel.addEventListener('click', function(ev){
        var ft = ev.target.closest && ev.target.closest('[data-k71-filter]');
        if (ft) {
          panel.querySelectorAll('[data-k71-filter]').forEach(function(b){ b.classList.remove('on'); });
          ft.classList.add('on');
          var wrap = document.getElementById('k71-dp-products-wrap');
          if (wrap) wrap.innerHTML = renderProducts(ft.getAttribute('data-k71-filter'));
          return;
        }
        var ab = ev.target.closest && ev.target.closest('[data-k71-add]');
        if (ab && s.cartAddUrl && s.csrf) {
          ab.disabled = true;
          ab.textContent = 'Adding…';
          fetch(s.cartAddUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': s.csrf },
            body: JSON.stringify({
              product_id: Number(ab.getAttribute('data-k71-add')),
              variant_id: ab.getAttribute('data-k71-var') ? Number(ab.getAttribute('data-k71-var')) : null,
              quantity: 1
            })
          }).then(function(){ ab.textContent = 'Added ✓'; setTimeout(function(){ ab.disabled = false; ab.textContent = 'Add to Bag'; }, 1400); })
            .catch(function(){ ab.disabled = false; ab.textContent = 'Add to Bag'; });
        }
      });

      document.body.appendChild(btn);
      document.body.appendChild(panel);
      var cls = document.getElementById('k71-dock-close');
      if (cls) cls.addEventListener('click', function(){ panel.classList.remove('open'); });
    }
  } catch (e) {}
})();
</script>
HTML;
    }
}
