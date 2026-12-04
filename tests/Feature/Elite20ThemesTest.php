<?php

namespace Tests\Feature;

use App\Http\Controllers\Vendor\ThemeMarketplaceController;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\StorefrontTheme;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class Elite20ThemesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_20_new_themes_have_unique_architectures_and_render_home_collection_product(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $controller = app(ThemeMarketplaceController::class);

        $new20 = \App\Services\Storefront\ThemeDefinitions\New20StorefrontThemes::definitions();
        $this->assertCount(20, $new20);
        $this->assertArrayNotHasKey('earth-and-grain', $new20);

        $vendor = new Vendor([
            'id' => 999902,
            'shop_name' => 'Studio K71',
            'slug' => 'studio-k71',
            'city' => 'Bengaluru',
            'status' => 'approved',
        ]);
        $vendor->id = 999902;
        $vendor->setRelation('settings', (object) ['return_window_days' => 14, 'processing_days' => 2]);

        $seenHeaders = [];
        $seenHomes = [];
        $seenCards = [];
        $seenFooters = [];

        foreach (array_keys($new20) as $themeId) {
            $manifest = $registry->getManifest($themeId);
            $this->assertNotNull($manifest, "Missing manifest for theme {$themeId}");

            $homeHtml = $controller->renderIsolatedPreviewFrame(
                Request::create("/preview/{$themeId}?page=home", 'GET'),
                $vendor,
                $manifest,
                "/preview/{$themeId}",
                false
            )->getContent();

            $this->assertStringContainsString("data-k71-theme=\"{$themeId}\"", $homeHtml);
            $this->assertMatchesRegularExpression('/data-bespoke-header="([^"]+)"/', $homeHtml);
            $this->assertMatchesRegularExpression('/data-bespoke-home="([^"]+)"/', $homeHtml);
            $this->assertMatchesRegularExpression('/data-bespoke-card="([^"]+)"/', $homeHtml);
            $this->assertMatchesRegularExpression('/data-bespoke-footer="([^"]+)"/', $homeHtml);
            $this->assertStringContainsString('k71-bespoke-stage', $homeHtml);

            if (preg_match('/data-bespoke-header="([^"]+)"/', $homeHtml, $mh)) {
                $seenHeaders[$mh[1]] = ($seenHeaders[$mh[1]] ?? 0) + 1;
            }
            if (preg_match('/data-bespoke-home="([^"]+)"/', $homeHtml, $mhome)) {
                $seenHomes[$mhome[1]] = ($seenHomes[$mhome[1]] ?? 0) + 1;
            }
            if (preg_match('/data-bespoke-card="([^"]+)"/', $homeHtml, $mcard)) {
                $seenCards[$mcard[1]] = ($seenCards[$mcard[1]] ?? 0) + 1;
            }
            if (preg_match('/data-bespoke-footer="([^"]+)"/', $homeHtml, $mfooter)) {
                $seenFooters[$mfooter[1]] = ($seenFooters[$mfooter[1]] ?? 0) + 1;
            }

            $collectionHtml = $controller->renderIsolatedPreviewFrame(
                Request::create("/preview/{$themeId}?page=collection", 'GET'),
                $vendor,
                $manifest,
                "/preview/{$themeId}",
                false
            )->getContent();

            $this->assertStringContainsString('data-k71-collection=', $collectionHtml);

            $productHtml = $controller->renderIsolatedPreviewFrame(
                Request::create("/preview/{$themeId}?page=product&product=preview-item-1", 'GET'),
                $vendor,
                $manifest,
                "/preview/{$themeId}",
                false
            )->getContent();

            $this->assertStringContainsString('data-pdp-layout=', $productHtml);
            $this->assertStringContainsString('id="k71-pdp-price"', $productHtml);
        }

        $this->assertCount(20, $seenHeaders, 'Each of the 20 new themes must have its own unique bespoke header');
        $this->assertCount(20, $seenHomes, 'Each of the 20 new themes must have its own unique bespoke homepage');
        $this->assertCount(20, $seenCards, 'Each of the 20 new themes must have its own unique bespoke card anatomy');
        $this->assertCount(20, $seenFooters, 'Each of the 20 new themes must have its own unique bespoke footer');
    }

    public function test_vendor_marketplace_excludes_retired_themes_and_displays_21_active_themes(): void
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$role->id]);
        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Meridian Goods',
            'slug' => 'meridian-goods',
            'city' => 'Mumbai',
            'status' => 'approved',
            'phone' => '9876543210',
            'email' => $user->email,
            'vendor_type' => 'clothing',
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');

        $response = $this->actingAs($user)->get(route('vendor.themes.index'));
        $response->assertStatus(200);
        $response->assertSee('Noir Atelier');
        $response->assertSee('Earth &amp; Grain', false);
        $response->assertSee('Signature House');

        // Retired themes must NOT appear in active catalogue UI
        $response->assertDontSee('Maison Élite');
        $response->assertDontSee('Chronograph');
        $response->assertDontSee('Velora');

        $this->assertEquals(22, StorefrontTheme::count());
    }

    public function test_live_storefront_commerce_cart_filtering_and_idempotent_reset_migration(): void
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$role->id]);
        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Chrome Horizon',
            'slug' => 'chrome-horizon',
            'city' => 'Delhi',
            'status' => 'approved',
            'phone' => '9876543211',
            'email' => $user->email,
            'vendor_type' => 'clothing',
            'published_theme_id' => 'chrome-atelier',
            'layout_preset' => 'chrome-atelier',
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');

        $category = Category::create([
            'name' => 'Horology Instruments',
            'slug' => 'horology-instruments',
            'status' => 'active',
        ]);

        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'title' => 'Calibre 04 Titanium Watch',
            'slug' => 'calibre-04-titanium-watch',
            'description' => 'Automatic micro-rotor movement.',
            'base_price' => 4250000,
            'gst_rate' => 12.00,
            'status' => 'active',
            'total_stock' => 4,
            'is_featured' => true,
        ]);

        $variant = \App\Models\ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'CAL04-TI-40',
            'size' => '40mm',
            'color' => 'Brushed Titanium',
            'stock' => 4,
            'price_override' => 4250000,
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $admin = User::factory()->create();
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        $service = app(ThemeMarketplaceService::class);
        $service->syncThemesToDatabase();
        $theme = StorefrontTheme::where('theme_id', 'chrome-atelier')->firstOrFail();
        $service->updateThemeCatalogue($theme, ['is_free' => true], $admin);

        $this->actingAs($user)->post(route('vendor.themes.publish', 'chrome-atelier'))->assertSessionHas('success');

        $resp = $this->get(route('storefront.show', ['slug' => $vendor->slug]));
        $resp->assertStatus(200);
        $resp->assertSee('data-k71-theme="chrome-atelier"', false);
        $resp->assertSee('Calibre 04 Titanium Watch');

        // Filtered collection search works cleanly
        $colResp = $this->get(route('storefront.collection', ['slug' => $vendor->slug, 'search' => 'Titanium', 'sort' => 'price_high']));
        $colResp->assertStatus(200);
        $colResp->assertSee('Calibre 04 Titanium Watch');

        $pdpResp = $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => 'calibre-04-titanium-watch']));
        $pdpResp->assertStatus(200);
        $pdpResp->assertSee('data-bespoke-pdp=', false);
        $pdpResp->assertSee('Calibre 04 Titanium Watch');

        // Real DB add-to-cart works cleanly across storefront stack
        $buyer = User::factory()->create();
        $this->actingAs($buyer)->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertStatus(200)->assertJsonPath('cart_count', 2);

        $this->actingAs($buyer)->getJson(route('cart.count'))->assertStatus(200)->assertJsonPath('count', 2);

        // Reset migration re-execution stays idempotent without harming products or vendors
        $migration = require database_path('migrations/2026_12_03_000001_reset_active_themes_to_20_new_plus_protected.php');
        $migration->up();
        $this->assertEquals(22, StorefrontTheme::count());
        $this->assertDatabaseHas('products', ['id' => $product->id, 'title' => 'Calibre 04 Titanium Watch']);
    }
}
