<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\StorefrontTheme;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $user = User::factory()->create(['email' => 'admin_tm_' . uniqid() . '@k71.test']);
        $user->roles()->syncWithoutDetaching([$role->id]);
        return $user;
    }

    protected function makeVendorUser(string $slug = 'odaline-shop', string $shopName = 'Atelier Odaline'): array
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create();
        $user->roles()->syncWithoutDetaching([$role->id]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $shopName,
            'slug' => $slug . '-' . uniqid(),
            'status' => 'approved',
            'verification_status' => 'verified',
            'vendor_type' => 'clothing',
            'city' => 'Mumbai',
            'layout_preset' => 'velora',
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');

        return [$user, $vendor];
    }

    public function test_theme_marketplace_registers_odaline_and_aurora_by_category_shelves(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $service = app(ThemeMarketplaceService::class);

        $service->syncThemesToDatabase();

        $all = $registry->getAllThemes();
        $this->assertArrayHasKey('odaline', $all);
        $this->assertArrayHasKey('aurora', $all);
        $this->assertEquals(2, StorefrontTheme::count());

        $shelves = $registry->getCategoryShelves();
        $this->assertEquals(3, $shelves['clothing']['target_count']);
        $this->assertEquals(1, $shelves['clothing']['active_count']);
        $this->assertEquals('odaline', $shelves['clothing']['themes'][0]['id']);

        $this->assertEquals(3, $shelves['automotive']['target_count']);
        $this->assertEquals(1, $shelves['automotive']['active_count']);
        $this->assertEquals('aurora', $shelves['automotive']['themes'][0]['id']);
    }

    public function test_vendor_and_admin_can_browse_preview_and_customize_odaline_and_aurora(): void
    {
        [$vendorUser, $vendor] = $this->makeVendorUser('runway-vendor', 'Maison Runway');
        $admin = $this->makeAdmin();

        $cat = Category::create(['name' => 'Dresses', 'slug' => 'dresses-' . uniqid(), 'status' => 'active']);
        $prod = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $cat->id,
            'title' => 'Palladio Poplin Midi Dress',
            'slug' => 'palladio-poplin-' . uniqid(),
            'description' => 'Italian cotton poplin.',
            'base_price' => 1490000,
            'gst_rate' => 12,
            'total_stock' => 6,
            'status' => 'active',
        ]);

        // Vendor marketplace index shows Odaline (Clothing) + Aurora (Automotive) + 3-slot roadmap
        $this->actingAs($vendorUser)
            ->get(route('vendor.themes.index'))
            ->assertOk()
            ->assertSee('Odaline')
            ->assertSee('Aurora')
            ->assertSee('Slot 2 of 3');

        // Vendor preview frame renders Odaline demo AND live modes cleanly
        $this->actingAs($vendorUser)
            ->get(route('vendor.themes.preview_frame', ['themeId' => 'odaline', 'mode' => 'demo', 'demo' => 1]))
            ->assertOk()
            ->assertSee('AUTUMN WINTER 2026')
            ->assertSee('SHOP THE LOOK')
            ->assertSee('PALLADIO LOAFER');

        // Customize Odaline, publish live, verify public storefront renders vendor's real product & custom season title
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'odaline'), [
                'theme_settings' => [
                    'odaline' => [
                        'collection_kicker' => 'HARBOUR ARCHIVE',
                        'season_title' => 'RESORT 2027',
                        'season_description' => 'Crisp unbleached poplin.',
                        'show_prices' => '1',
                        'show_wishlist' => '1',
                        'show_buy_complete_look' => '1',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'odaline'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('HARBOUR ARCHIVE')
            ->assertSee('RESORT 2027')
            ->assertSee('PALLADIO POPLIN MIDI DRESS')
            ->assertSee('BUY COMPLETE LOOK');

        // Activate Aurora and confirm Aurora hero video storefront renders live
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.publish', 'aurora'))
            ->assertRedirect(route('vendor.themes.index'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('Design That')
            ->assertSee('Lights the Way')
            ->assertSee('/themes/aurora/hero.mp4')
            ->assertSee('Palladio Poplin Midi Dress');

        // Admin governance view loads cleanly
        $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true])
            ->get(route('admin.themes.index'))
            ->assertOk()
            ->assertSee('Odaline')
            ->assertSee('Aurora');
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
        }
    }
}
