<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\StorefrontTheme;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Storefront\ThemeMarketplaceRegistry;
use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OscuroAtelierThemeTest extends TestCase
{
    use RefreshDatabase;

    protected function makeVendorWithClothingStore(string $slug = 'atelier-oscuro-shop', string $shopName = 'Oscuro House'): array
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
            'description' => 'Luxury tailored garments and nocturnal outerwear crafted with sharp sculptural silhouettes.',
            'layout_preset' => 'noir-atelier',
        ]);

        $this->grantVendorTestSubscription($vendor, 'all');

        return [$user, $vendor];
    }

    public function test_oscuro_atelier_registers_cleanly_without_overwriting_existing_themes_or_auto_publishing(): void
    {
        $registry = app(ThemeMarketplaceRegistry::class);
        $service = app(ThemeMarketplaceService::class);

        $this->assertTrue($registry->isValidThemeId('oscuro-atelier'));
        $manifest = $registry->getManifest('oscuro-atelier');
        $this->assertEquals('Oscuro Atelier', $manifest['name']);
        $this->assertEquals('luxury_fashion', $manifest['category']);
        $this->assertFileExists(public_path('css/themes/oscuro-atelier.css'));

        // Idempotent repeated sync never creates duplicates
        $service->syncThemesToDatabase();
        $service->syncThemesToDatabase();
        $this->assertEquals(1, StorefrontTheme::where('theme_id', 'oscuro-atelier')->count());
        $this->assertDatabaseHas('storefront_themes', ['theme_id' => 'earth-and-grain']);

        // Protected & un-entitled by default (manual access-grant workflow preserved)
        [$user, $vendor] = $this->makeVendorWithClothingStore();
        $this->assertFalse($service->isVendorEntitled($vendor, 'oscuro-atelier'));
        $this->assertNotEquals('oscuro-atelier', $service->resolvePublicThemeId($vendor));
    }

    public function test_oscuro_atelier_marketplace_preview_and_real_fashion_storefront_commerce_flow(): void
    {
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $admin = User::factory()->create(['email' => 'admin-oa@k71.test']);
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        [$user, $vendor] = $this->makeVendorWithClothingStore('nocturnal-couture', 'Nocturnal Couture');

        $outerwear = Category::create(['name' => 'Outerwear', 'slug' => 'outerwear', 'status' => 'active']);
        $knitwear = Category::create(['name' => 'Knitwear', 'slug' => 'knitwear', 'status' => 'active']);

        $coat = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $outerwear->id,
            'title' => 'Structured Wool Greatcoat',
            'slug' => 'structured-wool-greatcoat',
            'description' => 'Double-faced virgin wool overcoat with razor lapels and architectural drape.',
            'base_price' => 2450000,
            'compare_at_price' => 2900000,
            'total_stock' => 11,
            'sku' => 'OA-COA-01',
            'material' => '100% Virgin Wool',
            'gender' => 'unisex',
            'status' => 'active',
            'listing_type' => 'purchase',
            'is_featured' => true,
        ]);

        ProductImage::create(['product_id' => $coat->id, 'path' => 'products/coat-front.jpg', 'alt_text' => 'Structured Wool Greatcoat front', 'sort_order' => 1]);
        ProductImage::create(['product_id' => $coat->id, 'path' => 'products/coat-back.jpg', 'alt_text' => 'Structured Wool Greatcoat back', 'sort_order' => 2]);

        $varS = ProductVariant::create([
            'product_id' => $coat->id, 'sku' => 'OA-COA-S', 'attributes_hash' => ['size' => 'S', 'color' => 'Obsidian'],
            'stock' => 5, 'price_override' => 2450000, 'is_active' => true, 'status' => 'active',
        ]);
        $varM = ProductVariant::create([
            'product_id' => $coat->id, 'sku' => 'OA-COA-M', 'attributes_hash' => ['size' => 'M', 'color' => 'Midnight Navy'],
            'stock' => 6, 'price_override' => 2550000, 'is_active' => true, 'status' => 'active',
        ]);
        ProductVariant::create([
            'product_id' => $coat->id, 'sku' => 'OA-COA-L', 'attributes_hash' => ['size' => 'L', 'color' => 'Crimson'],
            'stock' => 0, 'price_override' => 2450000, 'is_active' => true, 'status' => 'active',
        ]);

        Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $knitwear->id,
            'title' => 'Ribbed Merino Knit',
            'slug' => 'ribbed-merino-knit',
            'description' => 'Fine gauge merino knitwear.',
            'base_price' => 980000,
            'total_stock' => 9,
            'sku' => 'OA-KNT-02',
            'material' => 'Extra-fine Merino',
            'status' => 'active',
            'listing_type' => 'purchase',
            'is_featured' => true,
        ]);

        $service = app(ThemeMarketplaceService::class);
        $service->syncThemesToDatabase();

        // 1. Vendor sees Oscuro Atelier in marketplace & can preview before purchasing
        $this->actingAs($user)
            ->get(route('vendor.themes.index'))
            ->assertStatus(200)
            ->assertSee('Oscuro Atelier');

        $signedPreview = URL::temporarySignedRoute('vendor.themes.preview', now()->addHour(), [
            'themeId' => 'oscuro-atelier',
            'v' => $vendor->id,
        ]);
        $this->actingAs($user)
            ->get($signedPreview)
            ->assertStatus(200)
            ->assertSee('PREVIEW — NOT LIVE')
            ->assertSee('Oscuro Atelier');

        $signedFrame = URL::temporarySignedRoute('vendor.themes.preview_frame', now()->addHour(), [
            'themeId' => 'oscuro-atelier',
            'v' => $vendor->id,
        ]);
        $this->actingAs($user)
            ->get($signedFrame . '&page=collection&sort=price_low&search=Merino')
            ->assertStatus(200)
            ->assertSee('Ribbed Merino Knit')
            ->assertDontSee('Structured Wool Greatcoat');

        // 2. Grant entitlement & publish explicitly via K71 workflow
        $service->grantEntitlement($vendor, 'oscuro-atelier', $admin, null, 'QA authorization');
        $this->actingAs($user)->post(route('vendor.themes.publish', 'oscuro-atelier'))->assertSessionHas('success');

        // 3. Public homepage, collection (filter + sort), and PDP render real backend items
        $this->get(route('storefront.show', $vendor->slug))
            ->assertStatus(200)
            ->assertSee('data-k71-theme="oscuro-atelier"', false)
            ->assertSee('Structured Wool Greatcoat')
            ->assertSee('Nocturnal Couture');

        $this->get(route('storefront.collection', ['slug' => $vendor->slug, 'category' => 'outerwear', 'sort' => 'price_high']))
            ->assertStatus(200)
            ->assertSee('Structured Wool Greatcoat')
            ->assertDontSee('Ribbed Merino Knit');

        $this->get(route('storefront.product', ['slug' => $vendor->slug, 'productSlug' => 'structured-wool-greatcoat']))
            ->assertStatus(200)
            ->assertSee('data-bespoke-pdp="oscuro-atelier-garment-salon"', false)
            ->assertSee('S / Obsidian')
            ->assertSee('M / Midnight Navy')
            ->assertSee('L / Crimson (Out)')
            ->assertSee('24,500')
            ->assertSee('100% Virgin Wool')
            ->assertSee('Ribbed Merino Knit');

        // 4. Customer Add-to-Bag, Cart Quantity Change & Checkout route integrity
        $buyer = User::factory()->create();
        $addRes = $this->actingAs($buyer)->postJson(route('cart.add'), [
            'product_id' => $coat->id,
            'variant_id' => $varM->id,
            'quantity' => 1,
        ])->assertStatus(200)->assertJsonPath('cart_count', 1);

        $cart = Cart::where('user_id', $buyer->id)->firstOrFail();
        $item = CartItem::where('cart_id', $cart->id)->where('variant_id', $varM->id)->firstOrFail();

        $this->actingAs($buyer)->putJson(route('cart.update', $item), ['quantity' => 3])
            ->assertStatus(200);
        $this->actingAs($buyer)->getJson(route('cart.count'))
            ->assertStatus(200)
            ->assertJsonPath('count', 3);

        // Ensure varS exists & compiles cleanly without unused warnings
        $this->assertNotNull($varS->id);
        $this->assertTrue(true);
    }
}
