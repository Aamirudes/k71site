<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StorefrontTheme;
use App\Models\ThemeCategory;
use App\Models\ThemeSourceImport;
use App\Models\ThemeSubcategory;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorBusinessItem;
use App\Models\VendorPortfolioItem;
use App\Models\VendorStorefrontRevision;
use App\Services\Storefront\ThemeSourceImportService;
use App\Services\Storefront\ThemeTaxonomySeederService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class K71ThemeMarketplaceV3Test extends TestCase
{
    use RefreshDatabase;

    protected function makeAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $user = User::factory()->create(['email' => 'admin_v3_' . uniqid() . '@k71.test']);
        $user->roles()->syncWithoutDetaching([$role->id]);
        session(['admin_2fa_verified' => true]);
        return $user;
    }

    protected function makeVendor(string $name = 'Studio Alpha'): array
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create(['email' => 'v_' . uniqid() . '@k71.test']);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $name,
            'slug' => 'studio-' . uniqid(),
            'status' => 'approved',
            'verification_status' => 'verified',
            'vendor_type' => 'clothing',
            'city' => 'Jaipur',
            'layout_preset' => 'velora',
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');
        $user->load('vendor');

        return [$user, $vendor];
    }

    public function test_taxonomy_seeds_three_main_categories_and_subcategories_idempotently(): void
    {
        $seeder = app(ThemeTaxonomySeederService::class);
        $res1 = $seeder->seed();
        $res2 = $seeder->seed();

        $this->assertSame(3, $res1['categories']);
        $this->assertSame($res1['categories'], ThemeCategory::count());
        $this->assertSame($res2['subcategories'], ThemeSubcategory::count());
        $this->assertGreaterThanOrEqual(85, ThemeSubcategory::count());
    }

    public function test_zip_importer_deduplicates_html_flags_assets_and_blocks_php(): void
    {
        $zipPath = sys_get_temp_dir() . '/k71_test_import_' . uniqid() . '.zip';
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE) === true);

        $sampleA = '<!doctype html><html><head><title>Test Sneaker Drop</title></head><body style="background:#0a0a0a"><h1>Aero</h1><img src="images/local.png"><script src="https://cdn.example.com/gsap.min.js"></script></body></html>';
        $zip->addFromString('sneaker-test-a.html', $sampleA);
        $zip->addFromString('sneaker-test-dup.html', $sampleA); // exact SHA-256 duplicate
        $zip->addFromString('evil-shell.php', '<?php system($_GET["c"]); ?>');
        $zip->addFromString('../escape.html', '<html>bad</html>');
        $zip->close();

        try {
            $stats = app(ThemeSourceImportService::class)->importFromZip($zipPath, null);
            $this->assertSame(1, $stats['converted']);
            $this->assertSame(1, $stats['duplicates']);
            $this->assertGreaterThanOrEqual(1, $stats['blocked']);

            $theme = StorefrontTheme::where('source_filename', 'sneaker-test-a.html')->firstOrFail();
            $this->assertSame('html_source', $theme->source_type);
            $this->assertSame('qa_pending', $theme->implementation_status);
            $this->assertFalse($theme->is_visible_in_catalogue);
            $this->assertContains('missing_assets', $theme->capabilities);
            $this->assertSame('duplicate', ThemeSourceImport::where('source_filename', 'sneaker-test-dup.html')->value('status'));

            // Clean up generated test source directory and temporary definition
            File::deleteDirectory(storage_path('app/' . ThemeSourceImportService::STORAGE_ROOT . '/' . $theme->theme_id));
            File::delete(base_path('themes/_definitions/' . $theme->theme_id . '.json'));
        } finally {
            @unlink($zipPath);
        }
    }

    public function test_public_marketplace_vendor_editor_isolation_and_cms_security(): void
    {
        app(ThemeTaxonomySeederService::class)->seed();

        // Create a clean test HTML source theme
        $themeId = 'k71-test-showcase';
        $dir = storage_path('app/' . ThemeSourceImportService::STORAGE_ROOT . '/' . $themeId);
        File::ensureDirectoryExists($dir);
        File::put($dir . '/index.html', '<!doctype html><html><head><title>Showcase</title></head><body><h1>Original Hero</h1></body></html>');

        try {
            $theme = StorefrontTheme::create([
                'theme_id' => $themeId,
                'slug' => $themeId,
                'name' => 'Test Showcase',
                'category' => 'clothing',
                'main_category_slug' => 'portfolio-gallery',
                'subcategory_slug' => '3d-experiences',
                'source_type' => 'html_source',
                'source_filename' => 'test-showcase.html',
                'appearance' => 'dark',
                'capabilities' => ['three', 'gsap'],
                'tagline' => 'Interactive 3D showcase.',
                'is_free' => true,
                'is_featured' => true,
                'is_visible_in_catalogue' => true,
                'is_preview_enabled' => true,
                'implementation_status' => 'ready',
            ]);

            // 1. Public Marketplace listing, detail & isolated preview frame
            $this->get(route('themes.marketplace.index'))
                ->assertOk()
                ->assertSee('Test Showcase')
                ->assertSee('Portfolio &amp; Gallery', false);

            $this->get(route('themes.marketplace.show', $theme->slug))
                ->assertOk()
                ->assertSee('sandbox="allow-scripts allow-forms"', false);

            $previewResp = $this->get(route('themes.marketplace.preview_frame', $theme->slug))
                ->assertOk()
                ->assertSee('Test Showcase');
            $this->assertSame('nosniff', $previewResp->headers->get('X-Content-Type-Options'));
            $this->assertSame('no-referrer', $previewResp->headers->get('Referrer-Policy'));
            $this->assertStringContainsString('noindex', (string) $previewResp->headers->get('X-Robots-Tag'));

            // 2. Vendor A customizes draft & XSS payload is sanitized
            [$userA, $vendorA] = $this->makeVendor('Vendor A');
            [$userB, $vendorB] = $this->makeVendor('Vendor B');

            $this->actingAs($userA)
                ->get(route('vendor.themes.customize', $themeId))
                ->assertOk()
                ->assertSee('Test Showcase');

            $this->actingAs($userA)
                ->postJson(route('vendor.themes.draft.autosave', $themeId), [
                    'config' => [
                        'brand_name' => 'Alpha Studio',
                        'hero_headline_override' => '<b>Clean</b> <script>alert(1)</script>Alpha',
                        'primary_color' => '#FF5500',
                    ],
                ])
                ->assertOk()
                ->assertJsonPath('ok', true);

            // Preview frame for Vendor A reflects sanitized custom brand; Vendor B does NOT
            $this->actingAs($userA)
                ->get(route('vendor.themes.preview_frame', ['themeId' => $themeId, 'mode' => 'live']))
                ->assertOk()
                ->assertSee('Alpha Studio')
                ->assertDontSee('<script>alert(1)</script>', false);

            $this->actingAs($userB)
                ->get(route('vendor.themes.preview_frame', ['themeId' => $themeId, 'mode' => 'live']))
                ->assertOk()
                ->assertDontSee('Alpha Studio');

            // 3. Publish explicitly for Vendor A & verify live storefront renders Component Engine theme
            $this->actingAs($userA)
                ->post(route('vendor.themes.publish', $themeId))
                ->assertRedirect(route('vendor.themes.index'));

            $this->get(route('storefront.show', $vendorA->slug))
                ->assertOk()
                ->assertSee('Alpha Studio')
                ->assertSee('data-k71-section', false);

            // Revision restore works cleanly
            $rev = VendorStorefrontRevision::create([
                'vendor_id' => $vendorA->id,
                'preset_key' => $themeId,
                'config_data' => ['brand_name' => 'Restored Studio'],
                'summary' => 'Old backup',
                'created_by' => $userA->id,
            ]);
            $this->actingAs($userA)
                ->post(route('vendor.themes.revisions.restore', [$themeId, $rev->id]))
                ->assertRedirect(route('vendor.themes.customize', $themeId));

            // 4. Portfolio & Business CMS vendor isolation
            $this->actingAs($userA)
                ->post(route('vendor.themes.cms.portfolio.store'), ['title' => 'Alpha Case Study'])
                ->assertRedirect();
            $pItem = VendorPortfolioItem::where('vendor_id', $vendorA->id)->firstOrFail();
            $this->actingAs($userB)
                ->delete(route('vendor.themes.cms.portfolio.destroy', $pItem))
                ->assertForbidden();

            $this->actingAs($userA)
                ->post(route('vendor.themes.cms.business.store'), ['type' => 'service', 'title' => '3D Brand Design'])
                ->assertRedirect();
            $bItem = VendorBusinessItem::where('vendor_id', $vendorA->id)->firstOrFail();
            $this->actingAs($userB)
                ->delete(route('vendor.themes.cms.business.destroy', $bItem))
                ->assertForbidden();

            // 5. Admin management access & dynamic category creation
            $admin = $this->makeAdmin();
            $this->actingAs($admin)
                ->withSession(['admin_2fa_verified' => true])
                ->get(route('admin.themes.index'))
                ->assertOk()
                ->assertSee('K71 Theme Marketplace Governance');

            $this->actingAs($admin)
                ->withSession(['admin_2fa_verified' => true])
                ->post(route('admin.themes.categories.store'), ['name' => 'Events & Expos', 'icon' => '★'])
                ->assertRedirect();
            $this->assertTrue(ThemeCategory::where('name', 'Events & Expos')->exists());
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
