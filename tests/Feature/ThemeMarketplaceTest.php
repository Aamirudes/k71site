<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StorefrontTheme;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorStorefrontConfig;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ThemeMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $user = User::factory()->create(['email' => 'admin@k71.test']);
        $user->roles()->syncWithoutDetaching([$role->id]);
        return $user;
    }

    protected function makeVendorUser(string $slug = 'atelier-test', string $shopName = 'Atelier Test'): array
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$role->id]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $shopName,
            'slug' => $slug,
            'status' => 'approved',
            'verification_status' => 'verified',
            'vendor_type' => 'clothing',
            'city' => 'Mumbai',
            'layout_preset' => 'velora',
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');

        return [$user, $vendor];
    }

    public function test_all_marketplace_themes_are_removed_and_registry_is_empty(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $service = app(ThemeMarketplaceService::class);

        $service->syncThemesToDatabase();

        $this->assertCount(0, $registry->getAllThemes());
        $this->assertCount(0, $registry->getNewThemes());
        $this->assertEquals(0, StorefrontTheme::count());
        $this->assertEmpty(ThemeMarketplaceRegistry::RETIRED_THEME_MIGRATION_MAP);
    }

    public function test_vendor_and_admin_theme_marketplace_pages_show_under_construction(): void
    {
        [$vendorUser] = $this->makeVendorUser();
        $admin = $this->makeAdmin();

        $this->actingAs($vendorUser)
            ->get(route('vendor.themes.index'))
            ->assertStatus(200)
            ->assertSee('Under Construction')
            ->assertSee('Theme Marketplace is Under Construction');

        $this->actingAs($vendorUser)
            ->get(route('vendor.themes.preview', 'noir-atelier'))
            ->assertStatus(200)
            ->assertSee('Under Construction');

        $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true])
            ->get(route('admin.themes.index'))
            ->assertStatus(200)
            ->assertSee('Under Construction')
            ->assertSee('Theme Marketplace is Under Construction');
    }

    public function test_default_10_storefront_presets_are_never_overridden_by_marketplace_themes(): void
    {
        [$user, $vendor] = $this->makeVendorUser('default-presets-shop', 'Default Presets Atelier');
        $service = app(ThemeMarketplaceService::class);

        $defaultTen = ['velora', 'noire', 'aurel', 'chroma', 'orbit', 'zenith', 'solaris', 'nexus', 'elysium', 'vogue'];

        foreach ($defaultTen as $preset) {
            $this->actingAs($user)
                ->postJson(route('vendor.design.activate'), ['preset' => $preset])
                ->assertStatus(200);

            $vendor->refresh();
            $this->assertEquals($preset, $service->resolvePublicThemeId($vendor));

            $response = $this->get(route('storefront.show', ['slug' => $vendor->slug, 'theme' => 'noir-atelier']));
            $response->assertStatus(200);
            $response->assertDontSee('data-k71-theme=', false);
            $response->assertSee('Default Presets Atelier');
        }
    }

    public function test_cleanup_migration_clears_stale_marketplace_configs_without_breaking_default_presets(): void
    {
        [$user, $vendor] = $this->makeVendorUser('stale-theme-shop', 'Stale Theme House');

        VendorStorefrontConfig::create([
            'vendor_id' => $vendor->id,
            'preset_key' => 'vogue',
            'draft_theme_id' => 'oscuro-atelier',
            'published_theme_id' => 'signature-house',
            'published_config' => ['preset' => 'vogue', 'theme_id' => 'signature-house'],
            'draft_config' => ['preset' => 'vogue', 'theme_id' => 'oscuro-atelier'],
            'is_published' => true,
        ]);

        $migration = require database_path('migrations/2026_12_06_000001_remove_all_marketplace_themes.php');
        $migration->up();

        $freshConfig = VendorStorefrontConfig::where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertNull($freshConfig->published_theme_id);
        $this->assertNull($freshConfig->draft_theme_id);
        $this->assertEquals('vogue', $freshConfig->preset_key);
        $this->assertArrayNotHasKey('theme_id', $freshConfig->published_config);

        $this->get(route('storefront.show', $vendor->slug))
            ->assertStatus(200)
            ->assertDontSee('data-k71-theme=', false)
            ->assertSee('Stale Theme House');
    }
}
