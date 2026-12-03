<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Vendor;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Tests\TestCase;

class Bespoke50ThemesRebuildTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_49_editable_themes_have_isolated_bespoke_templates_and_earth_and_grain_is_untouched(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $themes = $registry->getNewThemes();

        $this->assertCount(50, $themes);
        $this->assertArrayHasKey('earth-and-grain', $themes);

        // Earth & Grain must NEVER have a bespoke override directory
        $this->assertDirectoryDoesNotExist(resource_path('views/storefront/themes/bespoke/earth-and-grain'));

        $headers = [];
        $homes = [];
        $cards = [];
        $footers = [];

        foreach ($themes as $themeId => $manifest) {
            if ($themeId === 'earth-and-grain') {
                continue;
            }

            $dir = resource_path("views/storefront/themes/bespoke/{$themeId}");
            $this->assertDirectoryExists($dir, "Missing bespoke directory for {$themeId}");

            foreach (['header', 'home', 'card', 'collection', 'product', 'footer'] as $part) {
                $this->assertFileExists("{$dir}/{$part}.blade.php", "Missing {$part}.blade.php for {$themeId}");
            }

            // Ensure stale contrasting CSS override block is cleaned out
            $cssPath = public_path("css/themes/{$themeId}.css");
            $this->assertFileExists($cssPath);
            $css = file_get_contents($cssPath);
            $this->assertStringNotContainsString('/* === BESPOKE THEME IDENTITY', $css, "{$themeId}.css still has stale !important background override");
            $this->assertStringContainsString("/* === K71 BESPOKE STRUCTURAL FX START === */", $css);

            $headerHtml = file_get_contents("{$dir}/header.blade.php");
            $homeHtml = file_get_contents("{$dir}/home.blade.php");
            $cardHtml = file_get_contents("{$dir}/card.blade.php");
            $footerHtml = file_get_contents("{$dir}/footer.blade.php");

            if (preg_match('/data-bespoke-header="([^"]+)"/', $headerHtml, $m)) {
                $headers[$m[1]] = true;
            }
            if (preg_match('/data-bespoke-home="([^"]+)"/', $homeHtml, $m)) {
                $homes[$m[1]] = true;
            }
            if (preg_match('/data-bespoke-card="([^"]+)"/', $cardHtml, $m)) {
                $cards[$m[1]] = true;
            }
            if (preg_match('/data-bespoke-footer="([^"]+)"/', $footerHtml, $m)) {
                $footers[$m[1]] = true;
            }
        }

        $this->assertGreaterThanOrEqual(15, count($headers), 'Expected at least 15 distinct header architectures');
        $this->assertGreaterThanOrEqual(25, count($homes), 'Expected at least 25 distinct homepage architectures');
        $this->assertGreaterThanOrEqual(14, count($cards), 'Expected at least 14 distinct product card anatomies');
        $this->assertGreaterThanOrEqual(8, count($footers), 'Expected at least 8 distinct footer architectures');
    }

    public function test_earth_and_grain_renders_legacy_layout_while_rebuilt_themes_render_bespoke_shell(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $controller = app(\App\Http\Controllers\Vendor\ThemeMarketplaceController::class);

        $vendor = new Vendor([
            'id' => 999901,
            'shop_name' => 'Verification Showcase',
            'slug' => 'verification-showcase',
            'city' => 'Mumbai',
            'status' => 'approved',
        ]);
        $vendor->id = 999901;
        $vendor->setRelation('settings', (object) ['return_window_days' => 14, 'processing_days' => 2]);

        // Protected Earth & Grain must use untouched shared architecture & zero bespoke hooks
        $egManifest = $registry->getManifest('earth-and-grain');
        $egHtml = $controller->renderIsolatedPreviewFrame(
            Request::create('/preview/earth-and-grain?page=home', 'GET'),
            $vendor,
            $egManifest,
            '/preview/earth-and-grain',
            false
        )->getContent();

        $this->assertStringContainsString('data-k71-theme="earth-and-grain"', $egHtml);
        $this->assertStringContainsString('data-k71-architecture="sculptural-arch-sanctuary"', $egHtml);
        $this->assertStringNotContainsString('data-bespoke-home=', $egHtml);
        $this->assertStringNotContainsString('data-bespoke-header=', $egHtml);

        // Spot-check diverse rebuilt bespoke themes across categories render full bespoke stack + product titles
        foreach (['maison-elite', 'atelier-blanc', 'the-curator', 'street-culture', 'pixel-foundry', 'botanical-lab', 'fresh-market', 'color-theory'] as $themeId) {
            $manifest = $registry->getManifest($themeId);
            $homeHtml = $controller->renderIsolatedPreviewFrame(
                Request::create("/preview/{$themeId}?page=home", 'GET'),
                $vendor,
                $manifest,
                "/preview/{$themeId}",
                false
            )->getContent();

            $this->assertStringContainsString("data-k71-theme=\"{$themeId}\"", $homeHtml);
            $this->assertStringContainsString('data-bespoke-header=', $homeHtml);
            $this->assertStringContainsString('data-bespoke-home=', $homeHtml);
            $this->assertStringContainsString('data-bespoke-card=', $homeHtml);
            $this->assertStringContainsString('data-bespoke-footer=', $homeHtml);
            $this->assertStringContainsString('Preview Showcase Piece 01', $homeHtml);

            $pdpHtml = $controller->renderIsolatedPreviewFrame(
                Request::create("/preview/{$themeId}?page=product&product=preview-item-1", 'GET'),
                $vendor,
                $manifest,
                "/preview/{$themeId}",
                false
            )->getContent();

            $expectedPdp = $manifest['layout']['pdp_architecture'] ?? 'editorial-fullbleed';
            $this->assertStringContainsString("data-pdp-layout=\"{$expectedPdp}\"", $pdpHtml);
            $this->assertStringContainsString('data-bespoke-pdp=', $pdpHtml);
            $this->assertStringContainsString('id="k71-pdp-price"', $pdpHtml);
        }

        // Verify Three.js WebGL stages mounted across targeted 3D/Shader themes and NEVER on Earth & Grain
        $this->assertStringNotContainsString('k71-bespoke-stage', $egHtml);
        $this->assertStringNotContainsString('data-k71-3d-stage', $egHtml);

        foreach (['chronograph', 'luxe-objects', 'future-form', 'audio-atelier', 'obsidian', 'motion-lab', 'botanical-lab'] as $threeId) {
            $m = $registry->getManifest($threeId);
            $h = $controller->renderIsolatedPreviewFrame(
                Request::create("/preview/{$threeId}?page=home", 'GET'),
                $vendor,
                $m,
                "/preview/{$threeId}",
                false
            )->getContent();
            $this->assertStringContainsString('k71-bespoke-stage', $h);
            $this->assertStringContainsString('data-k71-3d-stage=', $h);
        }

        // Verify GSAP horizontal lookbook tracks exist on editorial runway themes
        foreach (['maison-elite', 'runway-01', 'velvet-beauty', 'coffee-culture', 'pop-form'] as $hsId) {
            $m = $registry->getManifest($hsId);
            $h = $controller->renderIsolatedPreviewFrame(
                Request::create("/preview/{$hsId}?page=home", 'GET'),
                $vendor,
                $m,
                "/preview/{$hsId}",
                false
            )->getContent();
            $this->assertStringContainsString('data-k71-hscroll', $h);
        }
    }
}
