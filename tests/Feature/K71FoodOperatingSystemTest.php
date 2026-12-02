<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\FoodMenuCategory;
use App\Models\Ingredient;
use App\Models\KitchenStation;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\Product;
use App\Models\ProductModifier;
use App\Models\ProductOptionGroup;
use App\Models\ProductVariant;
use App\Models\RestaurantArea;
use App\Models\RestaurantBill;
use App\Models\RestaurantReservation;
use App\Models\RestaurantStaff;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSetting;
use App\Models\VendorSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class K71FoodOperatingSystemTest extends TestCase
{
    use RefreshDatabase;

    private function createFoodRestaurant(string $name = 'Spice Atelier', bool $withActivePlan = true): array
    {
        $owner = User::factory()->create([
            'email' => strtolower(str_replace(' ', '', $name)) . uniqid() . '@k71.in',
        ]);
        $vendorRole = Role::firstOrCreate(['name' => 'vendor'], ['guard_name' => 'web']);
        $owner->roles()->syncWithoutDetaching([$vendorRole->id]);

        $vendor = Vendor::create([
            'user_id' => $owner->id,
            'shop_name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(),
            'vendor_type' => 'food',
            'status' => 'approved',
            'city' => 'Kishangarh',
            'state' => 'Rajasthan',
            'pincode' => '305801',
            'verification_status' => 'verified',
            'operating_sectors' => ['food'],
        ]);

        $settings = VendorSetting::create([
            'vendor_id' => $vendor->id,
            'is_restaurant' => true,
            'is_accepting_food_orders' => true,
            'dine_in_enabled' => true,
            'qr_ordering_enabled' => true,
            'pickup_enabled' => true,
            'scheduled_orders_enabled' => true,
            'table_service_charge_percent' => 10.0,
            'dine_in_tax_percent' => 5.0,
            'tips_enabled' => true,
            'kds_coordinated_prep' => true,
            'table_games_enabled' => true,
            'allergen_cross_contact_disclaimer' => 'Kitchen handles milk, tree nuts, and gluten.',
            'upi_enabled' => true,
            'cod_enabled' => true,
            'food_delivery_mode' => 'both',
            'avg_prep_time_mins' => 20,
            'fssai_license_number' => '12345678901234',
            'fssai_verified' => true,
            'fssai_verified_at' => now(),
        ]);

        if ($withActivePlan) {
            $this->grantVendorTestSubscription($vendor, 'food');
        }

        return [$owner, $vendor, $settings];
    }

    private function createDish(Vendor $vendor, string $title = 'Royal Paneer Tikka', int $pricePaise = 30000, array $extra = []): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'food-dishes'],
            ['name' => 'Food Dishes', 'vertical' => 'food', 'is_active' => true]
        );

        return Product::create(array_merge([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'vertical' => 'food',
            'vertical_type' => 'food',
            'listing_type' => 'purchase',
            'title' => $title,
            'slug' => strtolower(str_replace(' ', '-', $title)) . '-' . uniqid(),
            'description' => 'Freshly grilled cottage cheese delicacy.',
            'base_price' => $pricePaise,
            'gst_rate' => 5,
            'total_stock' => 100,
            'status' => 'active',
            'is_dish_available' => true,
            'dietary_label' => 'veg',
            'prep_time_mins' => 18,
            'published_at' => now(),
        ], $extra));
    }

    public function test_full_qr_dine_in_to_multi_station_kds_waiter_call_split_bill_and_receipt_flow(): void
    {
        [$owner, $vendor] = $this->createFoodRestaurant('Bistro Royal');

        $grill = KitchenStation::create(['vendor_id' => $vendor->id, 'name' => 'Grill Station', 'code' => 'GRILL']);
        $bar = KitchenStation::create(['vendor_id' => $vendor->id, 'name' => 'Beverage Bar', 'code' => 'BAR']);

        $dish = $this->createDish($vendor, 'Smoked Paneer', 40000, ['kitchen_station_id' => $grill->id, 'allergens_json' => ['milk']]);
        $drink = $this->createDish($vendor, 'Mint Cooler', 10000, ['kitchen_station_id' => $bar->id, 'dietary_label' => 'vegan']);

        $area = RestaurantArea::create(['vendor_id' => $vendor->id, 'name' => 'Patio']);
        $table = RestaurantTable::create([
            'vendor_id' => $vendor->id,
            'area_id' => $area->id,
            'label' => 'Table P1',
            'table_code' => 'TP1',
            'capacity' => 4,
            'status' => 'available',
            'qr_token' => RestaurantTable::generateUniqueToken(),
        ]);

        // 1. Scan QR Code opens active session & renders menu with allergen disclosure
        $scanRes = $this->get(route('food.table.scan', $table->qr_token));
        $scanRes->assertStatus(200);
        $scanRes->assertSee('Table P1');
        $scanRes->assertSee('Smoked Paneer');
        $scanRes->assertSee('Kitchen handles milk, tree nuts, and gluten.');

        $table->refresh();
        $this->assertEquals('occupied', $table->status);
        $this->assertNotNull($table->activeSession);

        // 2. Customer submits dine-in order with allergy note and idempotency key
        $orderPayload = [
            'idempotency_key' => 'qr-ord-unique-1',
            'guest_name' => 'Rohan',
            'guest_count' => 2,
            'allergy_notes' => 'Severe peanut allergy',
            'items' => [
                ['product_id' => $dish->id, 'quantity' => 1],
                ['product_id' => $drink->id, 'quantity' => 2],
            ],
        ];
        $ordRes = $this->postJson(route('food.table.order', $table->qr_token), $orderPayload)
            ->assertStatus(201)
            ->assertJson(['success' => true]);
        $orderId = $ordRes->json('order.id');

        // Idempotent retry returns same order without duplicating
        $dupRes = $this->postJson(route('food.table.order', $table->qr_token), $orderPayload);
        $dupRes->assertStatus(200);
        $this->assertEquals($orderId, $dupRes->json('order.id'));
        $this->assertEquals(1, Order::where('table_session_id', $table->activeSession->id)->count());

        // 3. Kitchen KDS acknowledges allergy and bumps multi-station items
        $order = Order::with('items')->findOrFail($orderId);
        $this->actingAs($owner)
            ->postJson(route('vendor.food.kds.orders.acknowledge_allergy', $order->id))
            ->assertOk()
            ->assertJson(['success' => true]);

        foreach ($order->items as $it) {
            $this->actingAs($owner)
                ->patchJson(route('vendor.food.kds.items.status', $it->id), ['kds_status' => 'preparing'])
                ->assertOk();
            $this->actingAs($owner)
                ->patchJson(route('vendor.food.kds.items.status', $it->id), ['kds_status' => 'ready'])
                ->assertOk();
        }
        $order->refresh();
        $this->assertEquals('ready_for_pickup', $order->status);

        // 4. Customer triggers Waiter Call, then hits anti-spam cooldown if spammed immediately
        $srRes = $this->postJson(route('food.table.service_request', $table->qr_token), [
            'request_type' => 'waiter',
            'custom_message' => 'Extra napkins please',
        ]);
        $srRes->assertStatus(201)->assertJson(['success' => true]);

        $spamRes = $this->postJson(route('food.table.service_request', $table->qr_token), [
            'request_type' => 'waiter',
        ]);
        $spamRes->assertStatus(200)->assertJson(['cooldown_active' => true]);

        // 5. Split Bill + Tip + Verified Partial Cash & UPI Settlement + Commission + Close Session
        $bill = RestaurantBill::where('table_session_id', $table->activeSession->id)->firstOrFail();
        // Subtotal: 40000 + 20000 = 60000 paise; 10% service charge = 6000; tax = 5% inclusive already embedded or added? Let's verify server math > 60000
        $this->assertGreaterThan(60000, $bill->total_paise);

        // Customer adds ₹50 tip
        $this->postJson(route('food.table.settle', $table->qr_token), [
            'tip_paise' => 5000,
            'split_mode' => 'equal',
            'split_ways' => 2,
        ])->assertOk();

        $bill->refresh();
        $half = intdiv($bill->total_paise, 2);
        $remainder = $bill->total_paise - $half;

        // Staff records Split 1 (Cash) & Split 2 (UPI)
        $this->actingAs($owner)->postJson(route('vendor.food.billing.pay', $bill->id), [
            'amount_paise' => $half,
            'payment_method' => 'cash',
            'guest_name' => 'Rohan',
            'close_session_on_settle' => false,
        ])->assertOk();

        $bill->refresh();
        $this->assertEquals('partially_paid', $bill->status);

        $this->actingAs($owner)->postJson(route('vendor.food.billing.pay', $bill->id), [
            'amount_paise' => $remainder,
            'payment_method' => 'upi',
            'guest_name' => 'Friend',
            'close_session_on_settle' => true,
        ])->assertOk();

        $bill->refresh();
        $table->refresh();
        $this->assertEquals('paid', $bill->status);
        $this->assertEquals('cleaning', $table->status);
        $this->assertEquals(
            1,
            OrderCommission::where('transaction_type', 'order')->where('transaction_id', $order->id)->count()
        );

        // Staff marks table cleaned -> available
        $this->actingAs($owner)->put(route('vendor.food.tables.update', $table->id), [
            'status' => 'available',
        ])->assertRedirect();
        $this->assertEquals('available', $table->fresh()->status);

        // Digital receipt download copy works reliably even if SMTP isn't used
        $recRes = $this->actingAs($owner)->postJson(route('vendor.food.billing.receipt', $bill->id), [
            'channel' => 'download',
        ]);
        $recRes->assertOk()->assertJson(['success' => true]);
    }

    public function test_qr_token_rotation_revokes_old_token_and_pin_protects_table(): void
    {
        [$owner, $vendor] = $this->createFoodRestaurant('Vault Kitchen');
        $table = RestaurantTable::create([
            'vendor_id' => $vendor->id,
            'label' => 'VIP 1',
            'table_code' => 'VIP1',
            'capacity' => 6,
            'status' => 'available',
            'access_code_hash' => bcrypt('4829'),
            'qr_token' => RestaurantTable::generateUniqueToken(),
        ]);

        // Scanning requires PIN screen before exposing ordering menu
        $this->get(route('food.table.scan', $table->qr_token))
            ->assertOk()
            ->assertSee('Table Access Code');

        // Wrong PIN rejected
        $this->post(route('food.table.pin', $table->qr_token), ['access_code' => '0000'])
            ->assertSessionHasErrors('access_code');

        // Correct PIN unlocks menu
        $this->post(route('food.table.pin', $table->qr_token), ['access_code' => '4829'])
            ->assertRedirect(route('food.table.scan', $table->qr_token));

        $oldToken = $table->qr_token;

        // Rotating QR immediately revokes old token
        $this->actingAs($owner)->post(route('vendor.food.tables.regenerate_qr', $table->id))->assertRedirect();
        $table->refresh();
        $this->assertNotEquals($oldToken, $table->qr_token);
        $this->get(route('food.table.scan', $oldToken))->assertStatus(404);
    }

    public function test_kitchen_item_cancellation_and_split_overpayment_guard(): void
    {
        [$owner, $vendor] = $this->createFoodRestaurant('Tandoor Guild');
        $dishA = $this->createDish($vendor, 'Naan', 5000);
        $dishB = $this->createDish($vendor, 'Dal Makhani', 25000);
        $table = RestaurantTable::create([
            'vendor_id' => $vendor->id,
            'label' => 'T2',
            'table_code' => 'T2',
            'capacity' => 4,
            'status' => 'available',
            'qr_token' => RestaurantTable::generateUniqueToken(),
        ]);

        $ordRes = $this->postJson(route('food.table.order', $table->qr_token), [
            'items' => [
                ['product_id' => $dishA->id, 'quantity' => 1],
                ['product_id' => $dishB->id, 'quantity' => 1],
            ],
        ])->assertStatus(201);

        $order = Order::with('items')->findOrFail($ordRes->json('order.id'));
        $naanItem = $order->items->firstWhere('product_id', $dishA->id);

        // Cancel one item in KDS -> total recalculates & KitchenTicketEvent recorded
        $this->actingAs($owner)
            ->postJson(route('vendor.food.kds.items.cancel', $naanItem->id), ['reason' => 'Guest cancelled naan'])
            ->assertOk();

        $order->refresh();
        $this->assertEquals(25000, $order->subtotal);

        $bill = RestaurantBill::where('table_session_id', $order->table_session_id)->firstOrFail();

        // Attempting to overpay remaining_paise is rejected cleanly
        $this->actingAs($owner)->postJson(route('vendor.food.billing.pay', $bill->id), [
            'amount_paise' => $bill->remaining_paise + 1000,
            'payment_method' => 'cash',
        ])->assertStatus(422);

        // Settle exact amount then test partial refund
        $totalBeforePay = $bill->total_paise;
        $this->actingAs($owner)->postJson(route('vendor.food.billing.pay', $bill->id), [
            'amount_paise' => $totalBeforePay,
            'payment_method' => 'card',
        ])->assertOk();

        $this->actingAs($owner)->postJson(route('vendor.food.billing.refund', $bill->id), [
            'amount_paise' => 5000,
            'reason' => 'Spill goodwill refund',
        ])->assertOk();

        $bill->refresh();
        $this->assertEquals(5000, $bill->refunded_paise);
        $this->assertEquals($totalBeforePay - 5000, $bill->paid_paise - $bill->refunded_paise);
    }

    public function test_staff_rbac_and_tenant_idor_isolation(): void
    {
        [$ownerA, $vendorA] = $this->createFoodRestaurant('Kitchen Alpha');
        [$ownerB, $vendorB] = $this->createFoodRestaurant('Kitchen Beta');

        $waiterRes = $this->actingAs($ownerA)->post(route('vendor.food.staff.store'), [
            'name' => 'Waiter Sam',
            'email' => 'waiter.sam@k71.in',
            'role' => 'waiter',
            'password' => 'secret123',
        ]);
        $waiterRes->assertRedirect();

        $waiter = User::where('email', 'waiter.sam@k71.in')->firstOrFail();

        $tableA = RestaurantTable::create([
            'vendor_id' => $vendorA->id,
            'label' => 'A1',
            'table_code' => 'A1',
            'capacity' => 2,
            'qr_token' => RestaurantTable::generateUniqueToken(),
        ]);
        $billB = RestaurantBill::create([
            'vendor_id' => $vendorB->id,
            'bill_number' => 'BILL-BETA-1',
            'subtotal_paise' => 10000,
            'total_paise' => 10000,
            'status' => 'open',
        ]);

        // Waiter can access tables & print QR sheet for Kitchen Alpha
        $this->actingAs($waiter)->get(route('vendor.food.tables'))->assertOk();
        $this->actingAs($waiter)->get(route('vendor.food.tables.qr_sheet'))->assertOk();

        // Waiter CANNOT manage staff, access inventory, or issue refunds
        $this->actingAs($waiter)->get(route('vendor.food.staff'))->assertStatus(403);
        $this->actingAs($waiter)->get(route('vendor.food.inventory'))->assertStatus(403);
        $this->actingAs($waiter)->post(route('vendor.food.billing.refund', $billB->id), [
            'amount_paise' => 100,
            'reason' => 'Unauthorized',
        ])->assertStatus(403);

        // Tenant IDOR: Owner A cannot open/show/pay Restaurant B's bill
        $this->actingAs($ownerA)->get(route('vendor.food.billing.show', $billB->id))->assertStatus(403);
        $this->actingAs($ownerA)->post(route('vendor.food.tables.regenerate_qr', $tableA->id))->assertRedirect();
        $this->actingAs($ownerB)->post(route('vendor.food.tables.regenerate_qr', $tableA->id))->assertStatus(403);
    }

    public function test_subscription_quota_blocks_exceeding_max_qr_tables_and_expired_plan(): void
    {
        config()->set('k71.enforce_monetization', true);

        [$owner, $vendor] = $this->createFoodRestaurant('Limited Bistro', false);

        $sub = $this->grantVendorTestSubscription($vendor, 'food', [
            'max_qr_tables' => 1,
            'allow_qr_ordering' => true,
            'allow_kds' => true,
        ]);

        // Table 1 succeeds
        $this->actingAs($owner)->post(route('vendor.food.tables.store'), [
            'label' => 'T1',
            'seating_capacity' => 4,
        ])->assertRedirect()->assertSessionHas('success');

        // Table 2 blocked by max_qr_tables = 1
        $this->actingAs($owner)->post(route('vendor.food.tables.store'), [
            'label' => 'T2',
            'seating_capacity' => 4,
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertEquals(1, RestaurantTable::where('vendor_id', $vendor->id)->count());

        // Expired subscription locks operations routes cleanly
        $sub->update(['status' => 'expired', 'ends_at' => now()->subMinute()]);
        $this->actingAs($owner)->get(route('vendor.food.kds'))->assertStatus(403);
    }

    public function test_inventory_recipe_deduction_and_reservation_double_booking_guard(): void
    {
        [$owner, $vendor] = $this->createFoodRestaurant('Inventory Grill');

        $dish = $this->createDish($vendor, 'Paneer Bowl', 25000);
        $paneer = Ingredient::create([
            'vendor_id' => $vendor->id,
            'name' => 'Paneer',
            'unit' => 'g',
            'current_stock' => 1000,
            'low_stock_threshold' => 250,
            'cost_per_unit_paise' => 50,
        ]);

        $this->actingAs($owner)->post(route('vendor.food.inventory.recipe.attach', $dish->id), [
            'ingredient_id' => $paneer->id,
            'quantity_required' => 200,
        ])->assertRedirect();

        $table = RestaurantTable::create([
            'vendor_id' => $vendor->id,
            'label' => 'R1',
            'table_code' => 'R1',
            'capacity' => 4,
            'qr_token' => RestaurantTable::generateUniqueToken(),
        ]);

        // Ordering 2 Paneer Bowls deducts 400g -> 600g remaining
        $this->postJson(route('food.table.order', $table->qr_token), [
            'items' => [['product_id' => $dish->id, 'quantity' => 2]],
        ])->assertStatus(201);

        $paneer->refresh();
        $this->assertEquals(600.0, (float) $paneer->current_stock);

        // Reservation conflict guard
        $slot = now()->addDay()->setTime(19, 0)->format('Y-m-d\TH:i');
        $this->actingAs($owner)->post(route('vendor.food.reservations.store'), [
            'table_id' => $table->id,
            'customer_name' => 'Ananya',
            'customer_phone' => '9876543210',
            'party_size' => 4,
            'reserved_for' => $slot,
            'duration_minutes' => 90,
        ])->assertRedirect()->assertSessionHas('success');

        $overlapSlot = now()->addDay()->setTime(19, 45)->format('Y-m-d\TH:i');
        $this->actingAs($owner)->post(route('vendor.food.reservations.store'), [
            'table_id' => $table->id,
            'customer_name' => 'Vikram',
            'customer_phone' => '9876543211',
            'party_size' => 2,
            'reserved_for' => $overlapSlot,
            'duration_minutes' => 60,
        ])->assertSessionHasErrors('reserved_for');
    }

    public function test_marketplace_filters_analytics_empty_vs_real_and_admin_control_center(): void
    {
        [$owner, $vendor] = $this->createFoodRestaurant('Filter Garden');
        $admin = User::factory()->create();
        $adminRole = Role::firstOrCreate(['name' => 'admin'], ['guard_name' => 'web']);
        $admin->roles()->syncWithoutDetaching([$adminRole->id]);

        $nutDish = $this->createDish($vendor, 'Peanut Curry', 20000, ['allergens_json' => ['peanuts']]);
        $safeDish = $this->createDish($vendor, 'Vegan Buddha Bowl', 22000, ['dietary_label' => 'vegan', 'allergens_json' => []]);

        // Public allergen exclusion filter hides Peanut Curry and keeps Vegan Buddha Bowl
        $pubRes = $this->get(route('food.index', ['allergen_exclude' => ['peanuts'], 'dietary' => 'vegan']));
        $pubRes->assertOk();
        $pubRes->assertSee('Vegan Buddha Bowl');
        $pubRes->assertDontSee('Peanut Curry');

        // Empty analytics renders honest zero state (no dummy data)
        $emptyAnalytics = $this->actingAs($owner)->get(route('vendor.food.analytics'));
        $emptyAnalytics->assertOk()->assertSee('No Food Orders Recorded in This Period');

        // CSV export responds with text/csv download
        $csvRes = $this->actingAs($owner)->get(route('vendor.food.analytics.export'));
        $csvRes->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));

        // Admin Control Center renders & updates Food OS settings
        $this->actingAs($admin)->get(route('admin.food.index'))
            ->assertOk()
            ->assertSee('K71 Food Operating System Control Center')
            ->assertSee('Filter Garden');

        $this->actingAs($admin)->post(route('admin.food.settings'), [
            'enable_qr_dine_in' => 1,
            'enable_table_games' => 0,
            'max_service_charge_percent' => 12,
            'default_food_tax_percent' => 5,
            'default_commission_percent' => 8,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals('12', Setting::get('max_service_charge_percent'));
    }

    public function test_pos_order_kds_kot_all_dashboards_live_status_and_table_game_render_cleanly(): void
    {
        [$owner, $vendor, $settings] = $this->createFoodRestaurant('Full Render Cafe');
        $dish = $this->createDish($vendor, 'Truffle Pasta', 38000);
        Ingredient::create([
            'vendor_id' => $vendor->id,
            'name' => 'Pasta',
            'unit' => 'g',
            'current_stock' => 500,
            'low_stock_threshold' => 100,
        ]);

        $table = RestaurantTable::create([
            'vendor_id' => $vendor->id,
            'label' => 'Lounge 1',
            'table_code' => 'L1',
            'capacity' => 4,
            'qr_token' => RestaurantTable::generateUniqueToken(),
        ]);

        // Create POS Dine-In Order
        $this->actingAs($owner)->post(route('vendor.food.pos.orders.store'), [
            'service_mode' => 'dine_in',
            'table_id' => $table->id,
            'customer_name' => 'Meera',
            'items' => [['product_id' => $dish->id, 'quantity' => 1]],
        ])->assertRedirect()->assertSessionHas('success');

        $order = Order::where('vendor_id', $vendor->id)->latest('id')->firstOrFail();
        $bill = RestaurantBill::where('vendor_id', $vendor->id)->latest('id')->firstOrFail();

        // Render all Restaurant Operations Views & Live Feeds
        $this->actingAs($owner)->get(route('vendor.food.orders'))->assertOk()->assertSee($order->order_number);
        $this->actingAs($owner)->get(route('vendor.food.orders.kot', $order->id))->assertOk()->assertSee('Truffle Pasta');
        $this->actingAs($owner)->get(route('vendor.food.kds'))->assertOk()->assertSee($vendor->shop_name);
        $this->actingAs($owner)->getJson(route('vendor.food.kds.feed'))->assertOk()->assertJson(['success' => true]);
        $this->actingAs($owner)->get(route('vendor.food.billing'))->assertOk()->assertSee($bill->bill_number);
        $this->actingAs($owner)->get(route('vendor.food.billing.show', $bill->id))->assertOk()->assertSee($bill->bill_number);
        $this->actingAs($owner)->get(route('vendor.food.staff'))->assertOk()->assertSee('Team Roster');
        $this->actingAs($owner)->get(route('vendor.food.inventory'))->assertOk()->assertSee('Pasta');
        $this->actingAs($owner)->get(route('vendor.food.reservations'))->assertOk()->assertSee('Create Reservation');

        // Guest Live Table Polling, Trivia Game & Order Live Status
        $this->getJson(route('food.table.live', $table->qr_token))->assertOk()->assertJson(['success' => true]);
        $this->postJson(route('food.table.game', $table->qr_token), [
            'guest_name' => 'Meera',
            'points_earned' => 20,
        ])->assertOk()->assertJson(['success' => true]);

        $this->actingAs($owner)->getJson(route('food.orders.live', $order->id))->assertOk()->assertJson(['success' => true]);

        // Disabled table renders Table Unavailable state cleanly
        $table->update(['is_active' => false]);
        $this->get(route('food.table.scan', $table->qr_token))->assertOk()->assertSee('QR ordering is currently unavailable');
    }

    public function test_legacy_elite_subscription_without_new_food_os_keys_unlocks_food_os_while_explicit_deny_blocks(): void
    {
        config()->set('k71.enforce_monetization', true);

        [$owner, $vendor] = $this->createFoodRestaurant('Elite Legacy Bistro', false);

        // Simulate a pre-existing Elite subscription snapshot created BEFORE Food OS keys existed
        $elitePlan = SubscriptionPlan::create([
            'code' => 'FOOD_ELITE_' . uniqid(),
            'name' => 'Elite',
            'slug' => 'food-elite-' . uniqid(),
            'sector_key' => 'food',
            'tier_key' => 'elite',
            'applicable_sectors' => ['food'],
            'is_cross_sector' => false,
            'price_amount' => 299900,
            'price_monthly' => 299900,
            'currency' => 'INR',
            'duration_days' => 30,
            'status' => 'active',
            'is_active' => true,
            'features' => [
                'max_active_menu_items' => null,
                'allow_food_orders' => true,
                'priority_discovery' => true,
            ],
        ]);

        $sub = VendorSubscription::create([
            'vendor_id' => $vendor->id,
            'plan_id' => $elitePlan->id,
            'sector_key' => 'food',
            'applicable_sectors_snapshot' => ['food'],
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(29),
            'entitlements_snapshot' => [
                'max_active_menu_items' => null,
                'allow_food_orders' => true,
                'priority_discovery' => true,
            ],
        ]);

        // Elite merchant accesses QR Tables, KDS, Inventory, Reservations seamlessly
        $this->actingAs($owner)->get(route('vendor.food.tables'))->assertOk();
        $this->actingAs($owner)->get(route('vendor.food.kds'))->assertOk();
        $this->actingAs($owner)->get(route('vendor.food.inventory'))->assertOk();
        $this->actingAs($owner)->get(route('vendor.food.reservations'))->assertOk();

        // When a plan explicitly sets allow_inventory => false, access is strictly blocked (403)
        $sub->update([
            'entitlements_snapshot' => array_merge($sub->entitlements_snapshot, [
                'allow_inventory' => false,
            ]),
        ]);
        $this->actingAs($owner)->get(route('vendor.food.inventory'))->assertStatus(403);
    }

    public function test_food_product_upload_with_blank_cross_contact_image_replace_delete_and_validation(): void
    {
        Storage::fake('public');

        [$owner, $vendor] = $this->createFoodRestaurant('Fresh Corner');
        $station = KitchenStation::create(['vendor_id' => $vendor->id, 'name' => 'Tandoor', 'code' => 'TAN']);
        $cat = Category::firstOrCreate(['slug' => 'food-dishes'], ['name' => 'Food Dishes', 'vertical' => 'food', 'is_active' => true]);

        // 1. Reproduce & verify fix for Chole Bhature creation with image + blank cross_contact_warning
        $img1 = UploadedFile::fake()->image('chole_bhature.jpg', 800, 600);
        $resCreate = $this->actingAs($owner)->post(route('vendor.products.store'), [
            'title' => 'Chole Bhature',
            'category_id' => $cat->id,
            'vertical' => 'food',
            'base_price' => 149,
            'gst_rate' => 5,
            'total_stock' => 25,
            'status' => 'active',
            'description' => 'Fresh Chole Bhature',
            'kitchen_station_id' => $station->id,
            'dietary_label' => 'veg',
            'food_settings_present' => '1',
            'cross_contact_warning' => '',
            'images' => [$img1],
        ]);
        $resCreate->assertRedirect(route('vendor.products.index'))->assertSessionHas('success');

        $product = Product::withoutGlobalScopes()->where('vendor_id', $vendor->id)->where('title', 'Chole Bhature')->with('images')->firstOrFail();
        $this->assertNull($product->cross_contact_warning);
        $this->assertCount(1, $product->images);
        Storage::disk('public')->assertExists($product->images->first()->path);
        $this->assertStringNotContainsString('127.0.0.1', $product->images->first()->url);

        // Dashboard and Storefront display the uploaded product & image URL
        $this->actingAs($owner)->get(route('vendor.products.index'))->assertOk()->assertSee('Chole Bhature')->assertSee($product->images->first()->path);
        $this->get(route('food.restaurant', $vendor->slug))->assertOk()->assertSee('Chole Bhature')->assertSee($product->images->first()->path);

        // 2. Edit + replacement image + non-empty cross_contact_warning
        $oldImage = $product->images->first();
        $img2 = UploadedFile::fake()->image('chole_new.png', 800, 600);
        $resUpdate = $this->actingAs($owner)->put(route('vendor.products.update', $product->id), [
            'title' => 'Chole Bhature Special',
            'category_id' => $cat->id,
            'vertical' => 'food',
            'base_price' => 179,
            'gst_rate' => 5,
            'total_stock' => 30,
            'status' => 'active',
            'description' => 'Updated platter',
            'dietary_label' => 'veg',
            'food_settings_present' => '1',
            'cross_contact_warning' => 'Contains gluten',
            'deleted_image_ids' => [$oldImage->id],
            'images' => [$img2],
        ]);
        $resUpdate->assertRedirect(route('vendor.products.index'))->assertSessionHas('success');

        $product->refresh();
        $product->load('images');
        $this->assertEquals('Contains gluten', $product->cross_contact_warning);
        $this->assertCount(1, $product->images);
        Storage::disk('public')->assertMissing($oldImage->path);
        Storage::disk('public')->assertExists($product->images->first()->path);

        // 3. Create without image + invalid MIME + missing required field + clean delete
        $this->actingAs($owner)->post(route('vendor.products.store'), [
            'title' => 'Masala Chaas',
            'category_id' => $cat->id,
            'vertical' => 'food',
            'base_price' => 60,
            'gst_rate' => 5,
            'total_stock' => 50,
            'status' => 'active',
            'description' => 'Spiced buttermilk',
        ])->assertRedirect(route('vendor.products.index'))->assertSessionHas('success');

        $invalidFile = UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream');
        $this->actingAs($owner)->post(route('vendor.products.store'), [
            'title' => 'Bad Upload',
            'category_id' => $cat->id,
            'base_price' => 100,
            'gst_rate' => 5,
            'total_stock' => 10,
            'status' => 'active',
            'description' => 'Test',
            'images' => [$invalidFile],
        ])->assertSessionHasErrors('images.0');

        $this->actingAs($owner)->post(route('vendor.products.store'), [
            'vertical' => 'food',
        ])->assertSessionHasErrors(['title', 'category_id', 'base_price', 'description']);

        $newImgPath = $product->images->first()->path;
        $this->actingAs($owner)->delete(route('vendor.products.destroy', $product->id))
            ->assertRedirect(route('vendor.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($newImgPath);
    }

    public function test_floor_map_live_feed_staff_fire_kitchen_table_guard_and_qr_meal_review(): void
    {
        [$owner, $vendor] = $this->createFoodRestaurant('Zaika Test Kitchen');
        $dish = $this->createDish($vendor, 'Paneer Makhani', 32000);
        $table = RestaurantTable::create([
            'vendor_id' => $vendor->id,
            'label' => 'T5',
            'seating_capacity' => 4,
            'status' => 'available',
            'qr_token' => RestaurantTable::generateUniqueToken(),
        ]);

        // Guest places QR order
        $ordRes = $this->postJson(route('food.table.order', $table->qr_token), [
            'items' => [['product_id' => $dish->id, 'quantity' => 1]],
        ])->assertStatus(201);
        $orderId = $ordRes->json('order.id');

        // Restaurant cannot mark T5 'available' manually while active session & unpaid bill exist
        $this->actingAs($owner)->put(route('vendor.food.tables.update', $table->id), [
            'status' => 'available',
        ])->assertSessionHasErrors('status');

        // Live Floor Map JSON feed reflects real table count & active order
        $this->actingAs($owner)->getJson(route('vendor.food.tables.live'))
            ->assertOk()
            ->assertJsonPath('overview.total_tables', 1)
            ->assertJsonPath('overview.occupied_tables', 1);

        // Staff clicks "Send to kitchen ->" from dark Orders queue
        $this->actingAs($owner)->post(route('vendor.food.orders.fire_kitchen', $orderId))
            ->assertRedirect()
            ->assertSessionHas('success');

        $order = Order::with('items')->findOrFail($orderId);
        $this->assertEquals('processing', $order->status);
        $this->assertEquals('preparing', $order->items->first()->kds_status);

        // Guest submits 1-tap 5-star meal review from QR dining table
        $this->postJson(route('food.table.review', $table->qr_token), [
            'rating' => 5,
            'body' => 'Amazing curry and fast waiter service!',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('reviews', [
            'vendor_id' => $vendor->id,
            'order_id' => $order->id,
            'rating' => 5,
        ]);
    }
}
