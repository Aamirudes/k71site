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

    public function test_all_20_elite_themes_have_unique_architectures_and_render_home_collection_product(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $controller = app(ThemeMarketplaceController::class);

        $eliteMap = $registry->getElite20Map();
        $this->assertCount(20, $eliteMap);
        $this->assertArrayNotHasKey('earth-and-grain', $eliteMap);

        $vendor = new Vendor([
            'id' => 999902,
            'shop_name' => 'Studio K71 Elite',
            'slug' => 'studio-k71-elite',
            'city' => 'Bengaluru',
            'status' => 'approved',
        ]);
        $vendor->id = 999902;
        $vendor->setRelation('settings', (object) ['return_window_days' => 14, 'processing_days' => 2]);

        $seenHeaders = [];
        $seenHomes = [];
        $seenCards = [];

        foreach (array_keys($eliteMap) as $themeId) {
            $manifest = $registry->getManifest($themeId);
            $this->assertNotNull($manifest, "Missing manifest for elite theme {$themeId}");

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

        // Assert strict architectural individuality across the 20 Elite themes
        $this->assertCount(20, $seenHeaders, 'Each of the 20 Elite themes must have its own unique bespoke header');
        $this->assertCount(20, $seenHomes, 'Each of the 20 Elite themes must have its own unique bespoke homepage');
        $this->assertCount(20, $seenCards, 'Each of the 20 Elite themes must have its own unique bespoke card anatomy');
    }

    public function test_vendor_marketplace_elite_20_filter_returns_all_20_elite_themes(): void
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

        $response = $this->actingAs($user)->get(route('vendor.themes.index', ['category' => 'elite_20']));
        $response->assertStatus(200);
        $response->assertSee('Elite 20 Studio');

        foreach (array_keys(ThemeMarketplaceRegistry::ELITE_20_STUDIO) as $eliteId) {
            $response->assertSee($eliteId);
        }
    }

    public function test_live_storefront_renders_elite_theme_with_real_database_products(): void
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$role->id]);
        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Velvet Meridian',
            'slug' => 'velvet-meridian',
            'city' => 'Delhi',
            'status' => 'approved',
            'phone' => '9876543211',
            'email' => $user->email,
            'vendor_type' => 'clothing',
            'published_theme_id' => 'chronograph',
            'layout_preset' => 'chronograph',
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');

        $category = Category::create([
            'name' => 'Horology Instruments',
            'slug' => 'horology-instruments',
            'status' => 'active',
        ]);

        Product::create([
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

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $admin = User::factory()->create();
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        $service = app(ThemeMarketplaceService::class);
        $service->syncThemesToDatabase();
        $theme = StorefrontTheme::where('theme_id', 'chronograph')->firstOrFail();
        $service->updateThemeCatalogue($theme, ['is_free' => true], $admin);

        $this->actingAs($user)->post(route('vendor.themes.publish', 'chronograph'))->assertSessionHas('success');

        $resp = $this->get(route('storefront.show', ['slug' => $vendor->slug]));
        $resp->assertStatus(200);
        $resp->assertSee('data-k71-theme="chronograph"', false);
        $resp->assertSee('Calibre 04 Titanium Watch');

        $colResp = $this->get(route('storefront.collection', ['slug' => $vendor->slug]));
        $colResp->assertStatus(200);
        $colResp->assertSee('Calibre 04 Titanium Watch');

        $pdpResp = $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => 'calibre-04-titanium-watch']));
        $pdpResp->assertStatus(200);
        $pdpResp->assertSee('data-bespoke-pdp=', false);
        $pdpResp->assertSee('Calibre 04 Titanium Watch');
    }
}
