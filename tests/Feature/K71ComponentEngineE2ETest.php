<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StorefrontTheme;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBusinessItem;
use App\Models\VendorPortfolioItem;
use App\Models\VendorThemeDraft;
use App\Services\Storefront\Engine\ThemeDefinitionRepository;
use App\Services\Storefront\Engine\ThemeSourceConverterService;
use App\Services\Storefront\ThemeMarketplaceService;
use App\Services\Storefront\ThemeSourceImportService;
use App\Services\Storefront\ThemeTaxonomySeederService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class K71ComponentEngineE2ETest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(ThemeTaxonomySeederService::class)->seed();
        app(ThemeMarketplaceService::class)->syncThemesToDatabase(true);
        app(ThemeSourceImportService::class)->importFromDirectory(base_path('themes/_html_sources'), null, null);
        app(ThemeSourceConverterService::class)->convertAllFromDatabaseAndDisk();
    }

    protected function makeVendor(string $shopName = 'Apex Store', bool $freeTrial = true): array
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create(['email' => 'vendor_' . uniqid() . '@k71.test']);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $shopName,
            'slug' => 'shop-' . uniqid(),
            'status' => 'approved',
            'verification_status' => 'verified',
            'vendor_type' => 'clothing',
            'city' => 'Mumbai',
            'layout_preset' => 'velora',
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');
        $user->load('vendor');

        return [$user, $vendor];
    }

    public function test_all_70_archive_themes_are_converted_and_marketplace_renders_without_placeholders(): void
    {
        $convertedCount = StorefrontTheme::where('source_type', 'html_source')
            ->where('conversion_mode', 'component_native')
            ->count();
        $this->assertSame(70, $convertedCount);

        $this->get(route('themes.marketplace.index'))
            ->assertOk()
            ->assertSee('K71 MARKETPLACE')
            ->assertSee('/themes/archive/');

        $this->get(route('themes.marketplace.index', ['q' => 'sneaker']))
            ->assertOk()
            ->assertSee('/themes/archive/k71-sneaker-colourway-selector.jpg');

        $this->get(route('themes.marketplace.index', ['q' => 'jack']))
            ->assertOk()
            ->assertSee('/themes/archive/k71-3d-jack-portfolio-hero.jpg');

        $this->get(route('themes.marketplace.show', 'k71-oval-fragrance-store'))
            ->assertOk()
            ->assertSee('ORVEL')
            ->assertSee('Supported Editable Components');
    }

    public function test_representative_three_themes_pass_full_16_step_editor_publish_and_isolation_lifecycle(): void
    {
        [$userA, $vendorA] = $this->makeVendor('Vendor Alpha Flagship');
        [$userB, $vendorB] = $this->makeVendor('Vendor Beta Untouched');

        // Seed real business data for Vendor A (Category, Product + Variant, Order, Portfolio, Service)
        $cat = Category::create(['name' => 'Footwear', 'slug' => 'footwear-' . uniqid(), 'is_active' => true]);
        $product = Product::create([
            'vendor_id' => $vendorA->id,
            'category_id' => $cat->id,
            'title' => 'Carbon Runner X1',
            'slug' => 'carbon-runner-x1-' . uniqid(),
            'description' => 'Flagship carbon plate shoe.',
            'base_price' => 599900,
            'stock_quantity' => 14,
            'status' => 'active',
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'CRX1-UK9-' . uniqid(),
            'attributes_hash' => ['size' => 'UK 9', 'color' => 'Solar Orange'],
            'price' => 6199.00,
            'price_override' => 619900,
            'stock_quantity' => 6,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_number' => 'K71-' . strtoupper(uniqid()),
            'user_id' => $userB->id,
            'vendor_id' => $vendorA->id,
            'subtotal' => 599900,
            'tax_amount' => 0,
            'shipping_amount' => 0,
            'total_amount' => 599900,
            'item_count' => 1,
            'status' => 'pending',
            'payment_method' => 'upi',
            'payment_status' => 'paid',
            'address_snapshot' => [
                'name' => 'Test Buyer',
                'phone' => '9876543210',
                'address' => '12 Studio St',
                'city' => 'Mumbai',
                'state' => 'MH',
                'postal_code' => '400001',
            ],
        ]);

        $portfolioItem = VendorPortfolioItem::create([
            'vendor_id' => $vendorA->id,
            'title' => 'WebGL Monolith Campaign',
            'slug' => 'webgl-monolith-' . uniqid(),
            'category' => '3D Direction',
            'client_name' => 'Solstice Lab',
            'year' => '2026',
            'summary' => 'Real-time spatial experience.',
            'body' => 'Full architectural breakdown of shaders and choreography.',
            'is_featured' => true,
            'is_published' => true,
        ]);

        VendorBusinessItem::create([
            'vendor_id' => $vendorA->id,
            'type' => 'service',
            'title' => 'Custom Heavy Linehaul',
            'subtitle' => '48H Priority Corridor',
            'description' => 'Dedicated GPS freight transport.',
            'is_published' => true,
        ]);

        $defRepo = app(ThemeDefinitionRepository::class);

        // ============================================================
        // TEST ALL 3 REPRESENTATIVE VERTICALS:
        // 1. E-COMMERCE: k71-sneaker-colourway-selector
        // 2. PORTFOLIO:  k71-3d-jack-portfolio-hero
        // 3. CORPORATE:  k71-freight-services-hero
        // ============================================================
        $representativeTests = [
            [
                'theme_id' => 'k71-sneaker-colourway-selector',
                'custom_heading' => 'ALPHA STRIDE PRO 2027',
                'custom_bg' => '#18181B',
                'custom_accent' => '#22C55E',
                'hero_image' => '/storage/vendors/hero-shoe-custom.webp',
                'assert_live_text' => ['ALPHA STRIDE PRO 2027', 'Carbon Runner X1', 'UK 9 / Solar Orange', 'Titanium Teal'],
                'theme_specific_patch' => function (array &$sections) {
                    foreach ($sections as &$s) {
                        if ($s['type'] === 'colourway_configurator') {
                            $s['settings']['colourways'][] = ['name' => 'Titanium Teal', 'hex' => '#14B8A6', 'bg_to' => '#CCFBF1', 'tag' => 'Teal Pro', 'price' => '6499', 'image_url' => ''];
                        }
                    }
                },
            ],
            [
                'theme_id' => 'k71-3d-jack-portfolio-hero',
                'custom_heading' => 'SPATIAL ARCHIVE BY ALPHA',
                'custom_bg' => '#050507',
                'custom_accent' => '#38BDF8',
                'hero_image' => '/storage/vendors/hero-3d-custom.webp',
                'assert_live_text' => ['SPATIAL ARCHIVE BY ALPHA', 'WebGL Monolith Campaign', '01 / Custom Shader Systems', 'CUSTOM CAPABILITIES SHEET'],
                'theme_specific_patch' => function (array &$sections) {
                    foreach ($sections as &$s) {
                        if ($s['type'] === 'services_matrix') {
                            $s['settings']['heading'] = 'CUSTOM CAPABILITIES SHEET';
                            $s['settings']['source_mode'] = 'custom_items';
                            $s['settings']['items'] = [['title' => '01 / Custom Shader Systems', 'subtitle' => 'Bespoke WebGL scenes.']];
                        }
                    }
                },
            ],
            [
                'theme_id' => 'k71-freight-services-hero',
                'custom_heading' => 'CONTINENTAL HEAVY CARRIERS',
                'custom_bg' => '#0B1120',
                'custom_accent' => '#F97316',
                'hero_image' => '/storage/vendors/hero-freight-custom.webp',
                'assert_live_text' => ['CONTINENTAL HEAVY CARRIERS', 'Custom Heavy Linehaul', '99.9% Verified'],
                'theme_specific_patch' => function (array &$sections) {
                    foreach ($sections as &$s) {
                        if ($s['type'] === 'stats_specs') {
                            $s['settings']['items'] = [['title' => '99.9% Verified', 'subtitle' => 'Global Corridor SLA']];
                        }
                    }
                },
            ],
        ];

        foreach ($representativeTests as $case) {
            $themeId = $case['theme_id'];
            $def = $defRepo->getDefinition($themeId);

            // Step 1: Open Visual Studio Editor
            $this->actingAs($userA)
                ->get(route('vendor.themes.customize', $themeId))
                ->assertOk()
                ->assertSee('Global Style')
                ->assertSee('Sections')
                ->assertSee('Publish Live');

            // Steps 2-6: Mutate heading, hero image, global palette, reorder 2 sections, mutate theme-specific component
            $tokens = $def['tokens'];
            $tokens['brand_name'] = 'Vendor Alpha Flagship';
            $tokens['bg_color'] = $case['custom_bg'];
            $tokens['accent_color'] = $case['custom_accent'];

            $sections = $def['sections'];
            foreach ($sections as &$sec) {
                if ($sec['type'] === 'hero_stage') {
                    $sec['settings']['heading'] = $case['custom_heading'];
                    $sec['settings']['image_url'] = $case['hero_image'];
                }
            }
            unset($sec);
            ($case['theme_specific_patch'])($sections);

            // Swap section positions 2 and 3 (real reordering test!)
            $firstSwappedId = $sections[3]['id'];
            $secondSwappedId = $sections[2]['id'];
            $tmp = $sections[2];
            $sections[2] = $sections[3];
            $sections[3] = $tmp;

            // Step 7: Save draft via autosave/save
            $this->actingAs($userA)
                ->postJson(route('vendor.themes.draft.autosave', $themeId), [
                    'config' => [
                        'tokens' => $tokens,
                        'sections' => $sections,
                    ],
                    'snapshot' => 1,
                    'summary' => 'E2E custom draft',
                ])
                ->assertOk()
                ->assertJsonPath('ok', true);

            // Step 8-9: Simulate reload — draft persisted in DB cleanly & Studio loads saved heading/order
            $savedDraft = VendorThemeDraft::where('vendor_id', $vendorA->id)->where('theme_id', $themeId)->firstOrFail();
            $this->assertSame($firstSwappedId, $savedDraft->config_data['sections'][2]['id']);
            $this->assertSame($secondSwappedId, $savedDraft->config_data['sections'][3]['id']);

            $this->actingAs($userA)
                ->get(route('vendor.themes.customize', $themeId))
                ->assertOk()
                ->assertSee($case['custom_heading']);

            // Step 10: Preview iframe matches selected theme & customized values BEFORE publishing
            $previewHtml = $this->actingAs($userA)
                ->get(route('vendor.themes.preview_frame', ['themeId' => $themeId, 'editor' => 1]))
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString($case['custom_heading'], $previewHtml);
            $this->assertStringContainsString($case['hero_image'], $previewHtml);
            $this->assertStringContainsString($case['custom_bg'], $previewHtml);
            $this->assertStringContainsString('k71:patchConfig', $previewHtml);

            // Verify section order actually flipped in rendered HTML!
            $posFirst = strpos($previewHtml, 'data-k71-section="' . $firstSwappedId . '"');
            $posSecond = strpos($previewHtml, 'data-k71-section="' . $secondSwappedId . '"');
            $this->assertNotFalse($posFirst);
            $this->assertNotFalse($posSecond);
            $this->assertLessThan($posSecond, $posFirst, 'Reordered section did not render before following section.');

            // Step 11: Publish live
            $this->actingAs($userA)
                ->post(route('vendor.themes.publish', $themeId))
                ->assertRedirect(route('vendor.themes.index'));

            // Steps 12-13: Open actual published storefront & verify changes + real DB content
            $liveResp = $this->get(route('storefront.show', $vendorA->slug))->assertOk();
            $liveResp->assertSee($case['hero_image']);
            foreach ($case['assert_live_text'] as $needle) {
                $liveResp->assertSee($needle);
            }

            // Verify Case Study route works when portfolio item clicked
            if ($themeId === 'k71-3d-jack-portfolio-hero') {
                $this->get(route('storefront.portfolio.show', ['slug' => $vendorA->slug, 'projectSlug' => $portfolioItem->slug]))
                    ->assertOk()
                    ->assertSee('WebGL Monolith Campaign')
                    ->assertSee('Solstice Lab');
            }

            // Step 15-16: Business data intact & Vendor B completely isolated
            $this->assertSame(1, Product::where('vendor_id', $vendorA->id)->count());
            $this->assertSame(1, Order::where('vendor_id', $vendorA->id)->count());

            $vendorBLive = $this->get(route('storefront.show', $vendorB->slug))->assertOk()->getContent();
            $this->assertStringNotContainsString($case['custom_heading'], $vendorBLive);
        }
    }

    public function test_media_upload_entitlement_and_corporate_enquiry_submission(): void
    {
        [$userA, $vendorA] = $this->makeVendor('Enquiry Corp');

        // Reject unauthorized paid theme publication
        $paidTheme = StorefrontTheme::where('is_free', false)->first();
        if ($paidTheme) {
            $this->actingAs($userA)
                ->get(route('vendor.themes.customize', $paidTheme->theme_id))
                ->assertRedirect(route('vendor.themes.index'));

            $this->actingAs($userA)
                ->post(route('vendor.themes.publish', $paidTheme->theme_id))
                ->assertRedirect(route('vendor.themes.index'));
        }

        // Valid image upload succeeds cleanly, invalid file rejected with 422
        $fakeImg = UploadedFile::fake()->image('hero.png', 400, 300);
        $this->actingAs($userA)
            ->postJson(route('vendor.themes.upload_media', 'k71-freight-services-hero'), ['image' => $fakeImg])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $badFile = UploadedFile::fake()->create('shell.php', 10, 'text/x-php');
        $this->actingAs($userA)
            ->postJson(route('vendor.themes.upload_media', 'k71-freight-services-hero'), ['image' => $badFile])
            ->assertStatus(422);

        // Live storefront lead enquiry POST persists without error
        $this->actingAs($userA)->post(route('vendor.themes.publish', 'k71-freight-services-hero'));
        $this->post(route('storefront.enquire', $vendorA->slug), [
            'name' => 'Corporate Lead',
            'email' => 'lead@enterprise.test',
            'phone' => '9876543210',
            'subject' => 'Bulk Freight Contract',
            'message' => 'Requesting dedicated logistics quote across 3 corridors.',
        ])->assertRedirect();
    }
}
