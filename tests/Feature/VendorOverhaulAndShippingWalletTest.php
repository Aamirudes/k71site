<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSetting;
use App\Models\VendorShippingWalletTopup;
use App\Services\Shipping\ShippingWalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VendorOverhaulAndShippingWalletTest extends TestCase
{
    use RefreshDatabase;

    private function makeApprovedVendor(string $type = 'clothing'): array
    {
        $role = Role::firstOrCreate(['name' => 'vendor'], ['display_name' => 'Vendor']);
        $user = User::factory()->create(['email' => uniqid('v_', true) . '@k71.test']);
        $user->roles()->syncWithoutDetaching([$role->id]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => 'Studio ' . uniqid(),
            'slug' => 'studio-' . uniqid(),
            'vendor_type' => $type,
            'status' => 'approved',
            'is_verified' => true,
            'pickup_address' => [
                'line_1' => '12 Main Market',
                'city' => 'Jaipur',
                'state' => 'Rajasthan',
                'pincode' => '302001',
                'contact_phone' => '9876543210',
            ],
        ]);
        $this->grantVendorTestSubscription($vendor, 'all');

        $settings = VendorSetting::create([
            'vendor_id' => $vendor->id,
            'shipping_type' => 'flat',
            'shipping_flat_rate' => 7500, // ₹75.00
            'upi_enabled' => true,
            'cod_enabled' => true,
            'upi_id' => 'mystore@okaxis',
        ]);

        return [$user, $vendor, $settings];
    }

    public function test_vendor_dashboard_cleanups_and_step_by_step_product_wizard(): void
    {
        [$user, $vendor] = $this->makeApprovedVendor('clothing');
        $cat = Category::create(['name' => 'Ethnic Wear', 'slug' => 'ethnic-' . uniqid(), 'vertical_type' => 'fashion_matrix', 'is_active' => true]);

        // 1. Store Identity & Logo removed from sidebar and /vendor/profile redirects to Store Design
        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertDontSee('Store Identity & Logo');

        $this->actingAs($user)
            ->get(route('vendor.profile'))
            ->assertRedirect(route('vendor.design.index'));

        // 2. Product upload wizard: no 1-Tap Autofill, description optional, specs dropdown, Skip Variables
        $createRes = $this->actingAs($user)->get(route('vendor.products.create'))->assertOk();
        $createRes->assertDontSee('1-Tap AI Launch Presets');
        $createRes->assertDontSee('Magic Auto-Fill');
        $createRes->assertSee('Skip Variables');
        $createRes->assertSee('Optional Dropdown');
        $createRes->assertSee('Step 2 of 5');

        // Submit product WITHOUT description
        $storeRes = $this->actingAs($user)->post(route('vendor.products.store'), [
            'title' => 'Minimal Linen Shirt',
            'category_id' => $cat->id,
            'description' => '',
            'base_price' => '1299',
            'gst_rate' => '5',
            'total_stock' => '20',
            'status' => 'active',
        ]);
        $storeRes->assertRedirect(route('vendor.products.index'));
        $this->assertDatabaseHas('products', [
            'vendor_id' => $vendor->id,
            'title' => 'Minimal Linen Shirt',
            'description' => '',
        ]);

        // 3. Shorts studio: Boost & Coin Ledger hidden
        $shortsRes = $this->actingAs($user)->get(route('vendor.shorts.index'))->assertOk();
        $shortsRes->assertDontSee('Boost Campaigns');
        $shortsRes->assertDontSee('Coin Ledger');
        $shortsRes->assertDontSee('Creator Coins');

        // 4. Settings: Processing time, return window, and Bank Name / IFSC removed; UPI ID retained
        $settingsRes = $this->actingAs($user)->get(route('vendor.settings'))->assertOk();
        $settingsRes->assertDontSee('Order Processing Time');
        $settingsRes->assertDontSee('Return Window');
        $settingsRes->assertDontSee('Bank Name');
        $settingsRes->assertDontSee('Bank IFSC Code');
        $settingsRes->assertSee('UPI ID / VPA');

        // 5. Subscription page: colorful visual presentation
        $subRes = $this->actingAs($user)->get(route('vendor.subscription.index'))->assertOk();
        $subRes->assertSee('Plan &amp; Store Entitlements', false);
        $subRes->assertSee('Plan Limits &amp; Capabilities', false);

        // 6. Store Design: Header Layout & Curated Accent Palette removed, Happy Customers step-by-step, Chroma Marquee conditional
        $designRes = $this->actingAs($user)->get(route('vendor.design.index'))->assertOk();
        $designRes->assertDontSee('Header Elements Layout &amp; Reordering', false);
        $designRes->assertDontSee('Curated Accent Palette');
        $designRes->assertSee('1. Customer');
        $designRes->assertSee('2. Quote');
        $designRes->assertSee('3. Media');
        $designHtml = $designRes->getContent();
        $this->assertMatchesRegularExpression('/id="chroma-marquee-section"[^>]*hidden/', $designHtml);

        // Activate Chroma preset -> Chroma Marquee Ribbon becomes visible (no hidden class)
        $this->actingAs($user)->postJson(route('vendor.design.activate'), ['preset' => 'chroma'])->assertOk();
        $chromaDesignHtml = $this->actingAs($user)->get(route('vendor.design.index'))->getContent();
        $this->assertDoesNotMatchRegularExpression('/id="chroma-marquee-section"[^>]*hidden/', $chromaDesignHtml);
    }

    public function test_checkout_uses_vendor_configured_shipping_and_hides_k71_phonepe_gateway(): void
    {
        [$vendorUser, $vendor, $settings] = $this->makeApprovedVendor('clothing');
        $settings->update([
            'shipping_type' => 'free_above',
            'shipping_free_above' => 200000, // Free above ₹2,000
            'shipping_flat_rate' => 8500,     // ₹85 below threshold!
        ]);

        $cat = Category::create(['name' => 'Kurtis', 'slug' => 'kurtis-' . uniqid(), 'status' => 'active']);
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $cat->id,
            'title' => 'Cotton Kurta',
            'slug' => 'cotton-kurta-' . uniqid(),
            'description' => 'Soft cotton',
            'base_price' => 50000, // ₹500 (< ₹2,000 threshold -> must charge ₹85 shipping!)
            'gst_rate' => 5,
            'total_stock' => 10,
            'status' => 'active',
        ]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'sku' => 'KURTA-M', 'stock' => 10]);

        $buyer = User::factory()->create();
        $cart = Cart::create(['user_id' => $buyer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'vendor_id' => $vendor->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
            'price_at_add' => 50000,
        ]);

        // 1. Checkout page must show ₹85.00 shipping (NOT Free!) and hide K71 PhonePe gateway option
        $chk = $this->actingAs($buyer)->get(route('checkout.vendor', $vendor->id))->assertOk();
        $chk->assertSee('85.00');
        $chk->assertSee('Direct Store UPI / QR Code');
        $chk->assertDontSee('PhonePe / UPI / Cards / NetBanking');
        $chk->assertDontSee('name="payment_method" value="phonepe"', false);

        // 2. Pincode quote API must honor ₹85.00 (8500 paise)
        $this->actingAs($buyer)
            ->postJson(route('checkout.shipping_rate', $vendor->id), ['pincode' => '400001'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'is_free' => false,
                'shipping_paise' => 8500,
                'shipping_formatted' => '₹85.00',
            ]);

        // 3. Attempting to submit hidden 'phonepe' gateway is rejected; 'upi' succeeds with ₹85 shipping
        $this->actingAs($buyer)
            ->post(route('checkout.process', $vendor->id), [
                'address_line_1' => '22 Hill Road',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400001',
                'phone' => '9876543210',
                'payment_method' => 'phonepe',
            ])
            ->assertSessionHasErrors('payment_method');

        $okRes = $this->actingAs($buyer)->post(route('checkout.process', $vendor->id), [
            'address_line_1' => '22 Hill Road',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'phone' => '9876543210',
            'payment_method' => 'upi',
        ]);
        $order = Order::firstOrFail();
        $okRes->assertRedirect(route('checkout.payment', $order->id));
        $this->assertSame(8500, (int) $order->shipping_amount);
        $this->assertSame(58500, (int) $order->total_amount);
    }

    public function test_confirm_pickup_requires_verified_shipping_wallet_balance_and_auto_deducts_provider_rate(): void
    {
        Storage::fake('public');
        Config::set('shipping.mode', 'sandbox');

        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Admin']);
        $admin = User::factory()->create(['email' => 'masteradmin_ship@k71.test']);
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        [$vendorUser, $vendor] = $this->makeApprovedVendor('clothing');
        $cat = Category::create(['name' => 'Jackets', 'slug' => 'jackets-' . uniqid(), 'status' => 'active']);
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $cat->id,
            'title' => 'Denim Jacket',
            'slug' => 'denim-jacket-' . uniqid(),
            'description' => 'Denim',
            'base_price' => 150000,
            'gst_rate' => 5,
            'total_stock' => 5,
            'status' => 'active',
        ]);
        $buyer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'K71-WALLET-' . rand(1000, 9999),
            'user_id' => $buyer->id,
            'vendor_id' => $vendor->id,
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => 'upi',
            'subtotal' => 150000,
            'tax_amount' => 0,
            'shipping_amount' => 7500,
            'discount_amount' => 0,
            'total_amount' => 157500,
            'item_count' => 1,
            'address_snapshot' => ['name' => 'Test Buyer', 'line_1' => 'MG Road', 'city' => 'Mumbai', 'state' => 'MH', 'pincode' => '400001', 'phone' => '9876543210'],
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 150000,
            'total_price' => 150000,
            'tax_amount' => 0,
            'gst_rate' => 5,
            'snapshot' => ['title' => 'Denim Jacket'],
        ]);

        // 1. Order detail shows 9251246505@fam UPI ID & topup wizard when balance is 0
        $showRes = $this->actingAs($vendorUser)->get(route('vendor.orders.show', $order))->assertOk();
        $showRes->assertSee('9251246505@fam');
        $showRes->assertSee('Shipping Wallet Setup Wizard');

        // 2. Confirm Pickup fails gracefully while balance is 0 & triggers needs_shipping_topup
        $failPickup = $this->actingAs($vendorUser)->post(route('vendor.orders.ship_automated', $order), [
            'courier_company_id' => 101,
        ]);
        $failPickup->assertSessionHas('needs_shipping_topup', true);
        $this->assertEquals(0, Shipment::count());

        // 3. Vendor pays ₹100 to 9251246505@fam and submits UTR + proof
        $proofFile = UploadedFile::fake()->image('upi_receipt.jpg', 500, 500);
        $topupRes = $this->actingAs($vendorUser)->post(route('vendor.shipping_wallet.topup'), [
            'order_id' => $order->id,
            'amount_rupees' => 100,
            'required_rate_paise' => 4200,
            'utr_number' => '435128940999',
            'proof_screenshot' => $proofFile,
        ]);
        $topupRes->assertSessionHasNoErrors();

        $topup = VendorShippingWalletTopup::firstOrFail();
        $this->assertSame('pending', $topup->status);
        $this->assertSame(10000, (int) $topup->amount_paise);
        $this->assertSame(ShippingWalletService::DEFAULT_PLATFORM_UPI, $topup->upi_vpa_used);

        // 4. Master Admin verifies proof -> balance becomes ₹100.00 (10000 paise)
        $this->actingAs($admin)
            ->withSession(['admin_2fa_passed' => true])
            ->post(route('admin.shipping_wallet.verify', $topup))
            ->assertRedirect();

        $this->assertSame('verified', $topup->fresh()->status);
        $this->assertSame(10000, (int) $vendor->fresh()->shipping_wallet_balance_paise);

        // 5. Vendor clicks Confirm Pickup again -> triggers Shiprocket & auto-deducts exact original listed provider rate (₹42.00 = 4200 paise)
        $okPickup = $this->actingAs($vendorUser)->post(route('vendor.orders.ship_automated', $order), [
            'courier_company_id' => 101,
        ]);
        $okPickup->assertSessionHasNoErrors();
        $this->assertEquals(1, Shipment::count());

        // Remaining balance = ₹100.00 - ₹42.00 = ₹58.00 (5800 paise)
        $this->assertSame(5800, (int) $vendor->fresh()->shipping_wallet_balance_paise);
        $this->assertDatabaseHas('vendor_shipping_wallet_transactions', [
            'vendor_id' => $vendor->id,
            'order_id' => $order->id,
            'type' => 'debit',
            'amount_paise' => 4200,
            'balance_after_paise' => 5800,
        ]);
    }
}
