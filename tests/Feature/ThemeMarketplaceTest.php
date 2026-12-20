<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\StorefrontTheme;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorThemeEntitlement;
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

        foreach (['odaline', 'aurora', 'scarf', 'thejealous', 'tech-galaxy', 'giftshop', 'libas', 'walfredo', 'patike', 'infinity', 'atelier-motion', 'sole-motion'] as $tid) {
            VendorThemeEntitlement::updateOrCreate(
                ['vendor_id' => $vendor->id, 'theme_id' => $tid],
                ['status' => VendorThemeEntitlement::STATUS_GRANTED, 'granted_at' => now()]
            );
        }

        $user->load('vendor');
        return [$user, $vendor];
    }

    public function test_theme_marketplace_registers_four_themes_across_clothing_and_footwear_shelves(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $service = app(ThemeMarketplaceService::class);

        $service->syncThemesToDatabase();

        $all = $registry->getAllThemes();
        $this->assertArrayHasKey('odaline', $all);
        $this->assertArrayHasKey('aurora', $all);
        $this->assertArrayHasKey('thejealous', $all);
        $this->assertArrayHasKey('scarf', $all);
        $this->assertArrayHasKey('tech-galaxy', $all);
        $this->assertArrayHasKey('giftshop', $all);
        $this->assertArrayHasKey('libas', $all);
        $this->assertArrayHasKey('walfredo', $all);
        $this->assertArrayHasKey('patike', $all);
        $this->assertArrayHasKey('infinity', $all);
        $this->assertArrayHasKey('atelier-motion', $all);
        $this->assertArrayHasKey('sole-motion', $all);
        $this->assertEquals(31, StorefrontTheme::count());

        $shelves = $registry->getCategoryShelves();
        foreach ($shelves as $slug => $shelf) {
            $this->assertEquals(0, $shelf['remaining_slots'], "Category {$slug} still has empty slots");
            $this->assertGreaterThanOrEqual(3, $shelf['active_count'], "Category {$slug} below target");
        }
        $this->assertEquals(3, $shelves['clothing']['target_count']);
        $this->assertEquals(6, $shelves['clothing']['active_count']);
        $clothingIds = array_column($shelves['clothing']['themes'], 'id');
        $this->assertEquals(['odaline', 'aurora', 'thejealous', 'libas', 'patike', 'atelier-motion'], $clothingIds);

        $this->assertEquals(3, $shelves['footwear']['target_count']);
        $this->assertEquals(4, $shelves['footwear']['active_count']);
        $footwearIds = array_column($shelves['footwear']['themes'], 'id');
        $this->assertEquals(['scarf', 'walfredo', 'infinity', 'sole-motion'], $footwearIds);

        $this->assertEquals(3, $shelves['electronics']['target_count']);
        $this->assertEquals(3, $shelves['electronics']['active_count']);
        $this->assertEquals('tech-galaxy', $shelves['electronics']['themes'][0]['id']);

        $this->assertEquals(3, $shelves['gifts']['target_count']);
        $this->assertEquals(3, $shelves['gifts']['active_count']);
        $this->assertEquals('giftshop', $shelves['gifts']['themes'][0]['id']);
    }

    public function test_vendor_next_tab_live_preview_uses_real_shop_and_preserves_public_store(): void
    {
        [$vendorUser, $vendor] = $this->makeVendorUser('preview-vendor', 'Maison Preview');

        $cat = Category::create(['name' => 'Footwear', 'slug' => 'footwear-' . uniqid(), 'status' => 'active']);
        $prod = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $cat->id,
            'title' => 'Monaco Leather Sneaker',
            'slug' => 'monaco-sneaker-' . uniqid(),
            'description' => 'Hand-lasted sneaker.',
            'base_price' => 450000,
            'gst_rate' => 12,
            'total_stock' => 8,
            'status' => 'active',
        ]);

        // Preview route redirects to vendor's own real storefront URL with signed preview flags
        $resp = $this->actingAs($vendorUser)
            ->get(route('vendor.themes.preview', 'scarf'));
        $resp->assertRedirect();
        $redirectUrl = (string) $resp->headers->get('Location');
        $this->assertStringContainsString('preview=1', $redirectUrl);
        $this->assertStringContainsString('preview_theme=scarf', $redirectUrl);
        $this->assertStringContainsString('preview_sig=', $redirectUrl);
        $this->assertStringContainsString('preview_exp=', $redirectUrl);

        // Signed preview works even without a shared session cookie across subdomains
        parse_str((string) parse_url($redirectUrl, PHP_URL_QUERY), $signedParams);
        auth()->logout();
        $this->get(route('storefront.show', array_merge(['slug' => $vendor->slug], $signedParams)))
            ->assertOk()
            ->assertSee('Maison Preview')
            ->assertSee('Monaco Leather Sneaker')
            ->assertSee('Explore All Collection');

        // Owner sees Scarf in live preview mode with real shop name & product
        $this->actingAs($vendorUser)
            ->get(route('storefront.show', ['slug' => $vendor->slug, 'preview' => 1, 'preview_theme' => 'scarf']))
            ->assertOk()
            ->assertSee('Maison Preview')
            ->assertSee('Monaco Leather Sneaker')
            ->assertSee('Explore All Collection');

        // Sticky session preview renders Scarf's bespoke PDP for owner
        $this->actingAs($vendorUser)
            ->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('UK Size Guide')
            ->assertSee('Buy it now');
    }

    public function test_all_four_themes_customize_publish_and_render_unique_home_and_pdp_views(): void
    {
        [$vendorUser, $vendor] = $this->makeVendorUser('atelier-vendor', 'Atelier Luxe');
        $admin = $this->makeAdmin();

        $cat = Category::create(['name' => 'Outerwear', 'slug' => 'outerwear-' . uniqid(), 'status' => 'active']);
        $prod = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $cat->id,
            'title' => 'Palladio Cashmere Trench',
            'slug' => 'palladio-trench-' . uniqid(),
            'description' => 'Brushed wool coat.',
            'base_price' => 2490000,
            'gst_rate' => 12,
            'total_stock' => 6,
            'status' => 'active',
        ]);

        // 1. Customize & publish Odaline with tagged product in Look 03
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
                        'looks' => [
                            2 => [
                                'title' => 'Harbour Overcoat',
                                'caption' => 'Custom look caption',
                                'product_ids' => [(string) $prod->id],
                            ],
                        ],
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'odaline'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('HARBOUR ARCHIVE')
            ->assertSee('RESORT 2027')
            ->assertSee('PALLADIO CASHMERE TRENCH');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('ADD TO ATELIER BAG');

        // 2. Customize & publish Aurora Clothing Boutique (MP4 blocked -> falls back to image/GIF)
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'aurora'), [
                'theme_settings' => [
                    'aurora' => [
                        'hero_title_line_1' => 'Linen tailored',
                        'hero_title_line_2' => 'for bright days.',
                        'hero_bg_image' => '/themes/aurora/hero.mp4',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'aurora'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('Linen tailored')
            ->assertDontSee('.mp4');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('Add to Shopping Bag');

        // 3. Publish Scarf Footwear & verify dedicated Footwear PDP
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.publish', 'scarf'))
            ->assertRedirect(route('vendor.themes.index'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('Elegance In Every')
            ->assertSee('Community Stories');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('Buy it now')
            ->assertSee('UK Size Guide');

        // 4. Publish TheJealous 3D Atelier & verify bespoke 3D storefront + PDP
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.publish', 'thejealous'))
            ->assertRedirect(route('vendor.themes.index'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('three-hero-viewport')
            ->assertSee('Available Pieces')
            ->assertSee('Built for Presence.');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('Architectural Monochrome Construction');

        // 5. Customize & publish Tech Galaxy 3D Technology Store & verify home + PDP
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'tech-galaxy'), [
                'theme_settings' => [
                    'tech-galaxy' => [
                        'hero_headline' => 'ORBITAL AUDIO, ARRIVED.',
                        'accent_color' => '#7C3AED',
                        'animation_intensity' => 'cinematic',
                        'default_mode' => 'dark',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'tech-galaxy'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('tg-universe-canvas')
            ->assertSee('ORBITAL AUDIO')
            ->assertSee('Palladio Cashmere Trench')
            ->assertSee('YOUR NEXT UPGRADE STARTS HERE.');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('Add to Tech Bag')
            ->assertSee('Buy Now');

        // 6. Customize & publish GiftBox Lavender Gift Shop theme & verify home + PDP
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'giftshop'), [
                'theme_settings' => [
                    'giftshop' => [
                        'hero_heading_1' => 'Curated Gifts',
                        'hero_heading_2' => 'Wrapped For You!',
                        'personalization_label' => '✨ ENGRAVE NAME',
                        'show_gift_addons' => '1',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'giftshop'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('Curated Gifts')
            ->assertSee('Shop By Category')
            ->assertSee('Palladio Cashmere Trench');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('ENGRAVE NAME')
            ->assertSee('Add to cart');

        // 7. Customize & publish Libas Plum ethnic fashion theme & verify home + PDP
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'libas'), [
                'theme_settings' => [
                    'libas' => [
                        'flash_bar_enabled' => '1',
                        'flash_bar_text' => 'Festive Sale Ends In',
                        'hero_badge' => 'WEDDING EDIT',
                        'hero_headline' => 'UTSAV',
                        'hero_discount' => 'UP TO 60% OFF',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'libas'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('Festive Sale Ends In')
            ->assertSee('SHOP BY CATEGORIES')
            ->assertSee('Palladio Cashmere Trench');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('PRODUCT INFORMATION')
            ->assertSee('ADD TO CART');

        // 8. Customize & publish Walfredo Cloud comic footwear theme & verify home + PDP
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'walfredo'), [
                'theme_settings' => [
                    'walfredo' => [
                        'hero_kicker' => 'Limited-edition',
                        'hero_line_1' => 'RETRO RUNNER',
                        'hero_pop_word' => 'DROPS',
                        'story_heading' => 'Built for miles.',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'walfredo'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('RETRO RUNNER')
            ->assertSee('Built for miles.')
            ->assertSee('Palladio Cashmere Trench');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('Buy it now')
            ->assertSee('ADD TO CART');

        // 9. Customize & publish Patike Atelier (clothing slot 5)
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'patike'), [
                'theme_settings' => [
                    'patike' => [
                        'eyebrow' => 'GENEVA · ATELIER',
                        'hero_headline' => 'Tailored cloud silhouettes.',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'patike'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('GENEVA · ATELIER')
            ->assertSee('Tailored cloud silhouettes.')
            ->assertSee('Palladio Cashmere Trench');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('Add to Bag');

        // 10. Customize & publish Infinity Court (footwear slot 3/3)
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'infinity'), [
                'theme_settings' => [
                    'infinity' => [
                        'hero_tagline' => 'BUILT FOR OVERTIME.',
                        'banner_line_1' => 'TEAM DROPS',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'infinity'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('BUILT FOR OVERTIME.')
            ->assertSee('TEAM DROPS')
            ->assertSee('Palladio Cashmere Trench');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('BUY NOW')
            ->assertSee('ADD TO BAG');

        // 11. Customize & publish Atelier Motion (K71 Theme 02: 3D Runway Fashion)
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'atelier-motion'), [
                'theme_settings' => [
                    'atelier-motion' => [
                        'hero_headline' => 'SILHOUETTES IN MOTION.',
                        'runway_title' => 'AUTUMN RUNWAY STUDY',
                        'default_mode' => 'light',
                        'animation_intensity' => 'cinematic',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'atelier-motion'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('SILHOUETTES IN MOTION.')
            ->assertSee('AUTUMN RUNWAY STUDY')
            ->assertSee('Palladio Cashmere Trench');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('Add to Bag')
            ->assertSee('Buy Now');

        // 12. Customize & publish Sole Motion (K71 Theme 03: 3D Footwear Lab)
        $this->actingAs($vendorUser)
            ->post(route('vendor.themes.draft.save', 'sole-motion'), [
                'theme_settings' => [
                    'sole-motion' => [
                        'hero_headline' => 'ENGINEERED GRIP.',
                        'sole_lab_headline' => 'TRACTION LAB 03.',
                    ],
                ],
                'publish_now' => '1',
            ])
            ->assertRedirect(route('vendor.themes.customize', 'sole-motion'));

        $this->get(route('storefront.show', $vendor->slug))
            ->assertOk()
            ->assertSee('ENGINEERED GRIP.')
            ->assertSee('TRACTION LAB 03.')
            ->assertSee('Palladio Cashmere Trench');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => $prod->slug]))
            ->assertOk()
            ->assertSee('ADD TO BAG')
            ->assertSee('BUY NOW');

        // Admin governance view loads all 12 themes cleanly
        $this->actingAs($admin)
            ->withSession(['admin_2fa_verified' => true])
            ->get(route('admin.themes.index'))
            ->assertOk()
            ->assertSee('Odaline')
            ->assertSee('Aurora')
            ->assertSee('The Jealous')
            ->assertSee('Scarf')
            ->assertSee('Tech Galaxy')
            ->assertSee('GiftBox Lavender')
            ->assertSee('Libas Plum')
            ->assertSee('Walfredo Cloud')
            ->assertSee('Patike Atelier')
            ->assertSee('Infinity Court')
            ->assertSee('Atelier Motion')
            ->assertSee('Sole Motion');
    }

    public function test_default_10_storefront_presets_are_never_overridden_by_marketplace_themes(): void
    {
        [$user, $vendor] = $this->makeVendorUser('default-presets-shop', 'Default Presets Atelier');
        $service = app(ThemeMarketplaceService::class);

        // Default 10 presets remain intact
        $defaultTen = ['velora', 'noire', 'aurel', 'chroma', 'orbit', 'zenith', 'solaris', 'nexus', 'elysium', 'vogue'];

        foreach ($defaultTen as $preset) {
            $this->actingAs($user)
                ->postJson(route('vendor.design.activate'), ['preset' => $preset])
                ->assertStatus(200);

            $vendor->refresh();
            $this->assertEquals($preset, $service->resolvePublicThemeId($vendor));
        }

        // Regression: ensureSynced() compares actual theme_ids, not only row count,
        // and resolvePublicThemeId() skips empty published_theme_id strings.
        StorefrontTheme::where('theme_id', 'giftshop')->delete();
        StorefrontTheme::create([
            'theme_id' => 'stale-old-theme',
            'slug' => 'stale-old-theme',
            'name' => 'Stale Old Theme',
            'category' => 'gifts',
            'is_free' => true,
            'implementation_status' => 'ready',
            'is_visible_in_catalogue' => true,
            'is_available_for_request' => true,
            'is_preview_enabled' => true,
            'price_paise' => 0,
            'currency' => 'INR',
        ]);
        $service->ensureSynced();
        $this->assertTrue(StorefrontTheme::where('theme_id', 'giftshop')->exists());
        $this->assertFalse(StorefrontTheme::where('theme_id', 'stale-old-theme')->exists());

        $vendor->storefrontConfig()->updateOrCreate(
            ['vendor_id' => $vendor->id],
            [
                'preset_key' => 'giftshop',
                'published_theme_id' => '',
                'published_config' => ['theme_id' => 'giftshop', 'preset' => 'giftshop'],
                'is_published' => true,
            ]
        );
        $vendor->unsetRelation('storefrontConfig');
        $this->assertEquals('giftshop', $service->resolvePublicThemeId($vendor));
    }
}
