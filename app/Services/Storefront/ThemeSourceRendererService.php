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

        // Apply SEO title/description safely if configured
        if ($cfg['seo_title'] !== '' || $cfg['brand_name'] !== '') {
            $newTitle = e($cfg['seo_title'] ?: $cfg['brand_name']);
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
            'isPreview' => $isPreview,
            'mainCategory' => $theme->main_category_slug ?: 'ecommerce-stores',
            'storeUrl' => $vendor ? route('storefront.show', $vendor->slug) : '#',
            'cartUrl' => route('cart.index'),
            'enquireUrl' => $vendor ? route('storefront.enquire', $vendor->slug) : '',
            'csrf' => $isPreview ? '' : csrf_token(),
        ];

        if ($vendor) {
            $productsPayload = Product::with(['images', 'variants'])
                ->where('vendor_id', $vendor->id)
                ->where('status', 'active')
                ->latest()
                ->take(18)
                ->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'slug' => $p->slug,
                    'price_inr' => round(($p->base_price ?? 0) / 100, 2),
                    'image' => $p->images->first()?->image_path ? asset('storage/' . ltrim($p->images->first()->image_path, '/')) : asset('images/product-placeholder.svg'),
                    'url' => route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $p->slug]),
                    'in_stock' => (int) $p->total_stock > 0,
                ])
                ->all();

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

        // Build non-destructive CSS customization layer + XSS-safe K71 interactive dock
        $overlay = $this->buildSafeOverlay($cfg, $storeMeta, $productsPayload, $portfolioPayload, $businessPayload);

        if (stripos($html, '</body>') !== false) {
            $html = preg_replace('/<\/body>/i', $overlay . '</body>', $html, 1) ?? ($html . $overlay);
        } else {
            $html .= $overlay;
        }

        // Inject font stylesheet if vendor selected custom heading/body font
        $fontLinks = '';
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

        // Keep SAMEORIGIN framing allowed so Theme Detail & Editor iframes work cleanly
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
#k71-ann{position:fixed;top:0;left:0;right:0;z-index:2147483000;background:#0a0a0a;color:#fff;font:600 12px/1.4 Inter,system-ui,sans-serif;text-align:center;padding:8px 14px;letter-spacing:.02em}
#k71-ann a{color:#fff;text-decoration:underline;margin-left:8px}
#k71-dock-btn{position:fixed;bottom:18px;z-index:2147483001;display:inline-flex;align-items:center;gap:8px;padding:11px 18px;border-radius:999px;border:1px solid rgba(255,255,255,.22);background:rgba(12,12,14,.92);color:#fff;font:700 12px/1 Inter,system-ui,sans-serif;letter-spacing:.04em;text-transform:uppercase;cursor:pointer;box-shadow:0 14px 36px rgba(0,0,0,.35);backdrop-filter:blur(12px);transition:transform .2s ease}
#k71-dock-btn:hover{transform:translateY(-2px)}
#k71-dock-panel{position:fixed;bottom:70px;z-index:2147483002;width:min(380px,calc(100vw - 24px));max-height:70vh;overflow:auto;background:#fff;color:#0a0a0a;border-radius:20px;box-shadow:0 24px 60px rgba(0,0,0,.32);border:1px solid rgba(0,0,0,.08);font:14px/1.45 Inter,system-ui,sans-serif;padding:18px;display:none}
#k71-dock-panel.open{display:block}
.k71-dp-hdr{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:1px solid #ececec;margin-bottom:12px}
.k71-dp-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.k71-dp-card{display:block;text-decoration:none;color:inherit;border:1px solid #ececec;border-radius:12px;overflow:hidden;background:#fafafa}
.k71-dp-card img{width:100%;aspect-ratio:1/1;object-fit:cover;display:block;background:#f0f0f0}
.k71-dp-card .meta{padding:8px;font-size:12px}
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

    if (c.show_k71_dock !== false) {
      var side = c.dock_position === 'bottom-left' ? 'left:18px;' : 'right:18px;';
      var btn = document.createElement('button');
      btn.id = 'k71-dock-btn';
      btn.type = 'button';
      btn.setAttribute('style', side + (c.primary_color ? 'border-color:' + esc(c.primary_color) + ';' : ''));
      var label = s.mainCategory === 'portfolio-gallery' ? (c.portfolio_heading || 'Selected Works') : (s.mainCategory === 'business-corporate' ? 'Services & Contact' : (c.catalog_heading || 'Shop Store'));
      btn.textContent = '◈ ' + label;

      var panel = document.createElement('div');
      panel.id = 'k71-dock-panel';
      panel.setAttribute('style', side);

      var html = '<div class="k71-dp-hdr"><div><strong style="font-size:15px;">' + esc(s.name || 'K71 Store') + '</strong>' + (s.isPreview ? '<div style="font-size:11px;color:#666;">Isolated Live Preview Mode</div>' : '') + '</div><button type="button" id="k71-dock-close" style="border:0;background:#f2f2f2;width:28px;height:28px;border-radius:999px;cursor:pointer;font-weight:700;">×</button></div>';

      if (s.mainCategory === 'portfolio-gallery' && (data.portfolio || []).length) {
        html += '<div class="k71-dp-list">' + data.portfolio.map(function(p){
          return '<a class="k71-dp-row" href="' + esc(p.url) + '" target="_top" style="text-decoration:none;color:inherit;"><strong>' + esc(p.title) + '</strong><div style="font-size:12px;color:#555;">' + esc([p.category, p.year].filter(Boolean).join(' · ')) + '</div></a>';
        }).join('') + '</div>';
      } else if (s.mainCategory === 'business-corporate' && (data.business || []).length) {
        html += '<div class="k71-dp-list">' + data.business.map(function(b){
          return '<div class="k71-dp-row"><div style="font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:#666;font-weight:700;">' + esc(b.type) + '</div><strong>' + esc(b.title) + '</strong><div style="font-size:12px;color:#555;">' + esc(b.description || b.subtitle || '') + '</div></div>';
        }).join('') + '</div>';
      } else if ((data.products || []).length) {
        html += '<div class="k71-dp-grid">' + data.products.slice(0, 8).map(function(p){
          return '<a class="k71-dp-card" href="' + esc(p.url) + '" target="_top"><img src="' + esc(p.image) + '" alt="' + esc(p.title) + '"><div class="meta"><div style="font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(p.title) + '</div>' + (c.show_prices !== false ? '<div style="margin-top:2px;font-weight:800;">₹' + esc(p.price_inr) + '</div>' : '') + '</div></a>';
        }).join('') + '</div>';
      } else {
        html += '<p style="font-size:13px;color:#555;margin:0 0 12px;">Connected to K71 platform services. Add products, projects, or services in your Vendor Dashboard to display live records here.</p>';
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
