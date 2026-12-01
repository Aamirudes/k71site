<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend vendor_settings for full K71 Food Operating System configuration
        if (Schema::hasTable('vendor_settings')) {
            Schema::table('vendor_settings', function (Blueprint $table) {
                $cols = [
                    'dine_in_enabled' => fn () => $table->boolean('dine_in_enabled')->default(true)->after('food_delivery_mode'),
                    'qr_ordering_enabled' => fn () => $table->boolean('qr_ordering_enabled')->default(true)->after('dine_in_enabled'),
                    'pickup_enabled' => fn () => $table->boolean('pickup_enabled')->default(true)->after('qr_ordering_enabled'),
                    'scheduled_orders_enabled' => fn () => $table->boolean('scheduled_orders_enabled')->default(false)->after('pickup_enabled'),
                    'table_service_charge_percent' => fn () => $table->decimal('table_service_charge_percent', 5, 2)->default(0)->after('food_tax_percent'),
                    'dine_in_tax_percent' => fn () => $table->decimal('dine_in_tax_percent', 5, 2)->nullable()->after('table_service_charge_percent'),
                    'tips_enabled' => fn () => $table->boolean('tips_enabled')->default(true)->after('dine_in_tax_percent'),
                    'tip_presets_json' => fn () => $table->json('tip_presets_json')->nullable()->after('tips_enabled'),
                    'tip_distribution_policy' => fn () => $table->string('tip_distribution_policy', 40)->default('pool_all')->after('tip_presets_json'),
                    'kds_coordinated_prep' => fn () => $table->boolean('kds_coordinated_prep')->default(true)->after('tip_distribution_policy'),
                    'kds_rush_threshold_mins' => fn () => $table->unsignedSmallInteger('kds_rush_threshold_mins')->default(15)->after('kds_coordinated_prep'),
                    'require_table_access_code' => fn () => $table->boolean('require_table_access_code')->default(false)->after('kds_rush_threshold_mins'),
                    'require_dine_in_email' => fn () => $table->boolean('require_dine_in_email')->default(false)->after('require_table_access_code'),
                    'table_games_enabled' => fn () => $table->boolean('table_games_enabled')->default(false)->after('require_dine_in_email'),
                    'loyalty_enabled' => fn () => $table->boolean('loyalty_enabled')->default(false)->after('table_games_enabled'),
                    'allergen_cross_contact_disclaimer' => fn () => $table->text('allergen_cross_contact_disclaimer')->nullable()->after('loyalty_enabled'),
                    'supported_currencies_json' => fn () => $table->json('supported_currencies_json')->nullable()->after('allergen_cross_contact_disclaimer'),
                    'supported_languages_json' => fn () => $table->json('supported_languages_json')->nullable()->after('supported_currencies_json'),
                    'restaurant_gallery_json' => fn () => $table->json('restaurant_gallery_json')->nullable()->after('supported_languages_json'),
                    'delivery_radius_km' => fn () => $table->decimal('delivery_radius_km', 6, 2)->nullable()->after('restaurant_gallery_json'),
                    'delivery_zones_json' => fn () => $table->json('delivery_zones_json')->nullable()->after('delivery_radius_km'),
                ];
                foreach ($cols as $col => $def) {
                    if (!Schema::hasColumn('vendor_settings', $col)) {
                        $def();
                    }
                }
            });
        }

        // 2. Restaurant Branches
        if (!Schema::hasTable('restaurant_branches')) {
            Schema::create('restaurant_branches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('code', 30)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('state', 100)->nullable();
                $table->string('pincode', 15)->nullable();
                $table->string('phone', 25)->nullable();
                $table->string('opening_time', 10)->default('10:00');
                $table->string('closing_time', 10)->default('23:00');
                $table->boolean('is_primary')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->index(['vendor_id', 'is_active'], 'rest_branches_vendor_active_idx');
            });
        }

        // 3. Multi-station Kitchen Routing
        if (!Schema::hasTable('kitchen_stations')) {
            Schema::create('kitchen_stations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name', 80);
                $table->string('code', 30)->nullable();
                $table->string('color_hex', 20)->default('#F59E0B');
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->index(['vendor_id', 'is_active', 'sort_order'], 'kds_stations_vendor_sort_idx');
            });
        }

        // 4. Extend food_menu_categories with default station
        if (Schema::hasTable('food_menu_categories')) {
            Schema::table('food_menu_categories', function (Blueprint $table) {
                if (!Schema::hasColumn('food_menu_categories', 'default_kitchen_station_id')) {
                    $table->unsignedBigInteger('default_kitchen_station_id')->nullable()->after('sort_order')->index();
                }
            });
        }

        // 5. Extend products with station & structured allergen metadata
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'kitchen_station_id')) {
                    $table->unsignedBigInteger('kitchen_station_id')->nullable()->after('food_menu_category_id')->index();
                }
                if (!Schema::hasColumn('products', 'allergens_json')) {
                    $table->json('allergens_json')->nullable()->after('dietary_label');
                }
                if (!Schema::hasColumn('products', 'allergen_notes')) {
                    $table->string('allergen_notes', 500)->nullable()->after('allergens_json');
                }
                if (!Schema::hasColumn('products', 'cross_contact_warning')) {
                    $table->boolean('cross_contact_warning')->default(true)->after('allergen_notes');
                }
                if (!Schema::hasColumn('products', 'is_allergen_free_verified')) {
                    $table->boolean('is_allergen_free_verified')->default(false)->after('cross_contact_warning');
                }
            });
        }

        // 6. Dining Areas / Floors
        if (!Schema::hasTable('restaurant_areas')) {
            Schema::create('restaurant_areas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->string('name', 80);
                $table->string('floor_label', 50)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['vendor_id', 'is_active', 'sort_order'], 'rest_areas_vendor_sort_idx');
            });
        }

        // 7. Restaurant Tables & Revocable QR Credentials
        if (!Schema::hasTable('restaurant_tables')) {
            Schema::create('restaurant_tables', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->foreignId('area_id')->nullable()->constrained('restaurant_areas')->nullOnDelete();
                $table->string('label', 40);
                $table->unsignedSmallInteger('seating_capacity')->default(4);
                $table->string('status', 30)->default('available')->index();
                $table->string('qr_token', 64)->unique();
                $table->unsignedInteger('qr_token_version')->default(1);
                $table->timestamp('qr_revoked_at')->nullable();
                $table->string('access_code_hash', 255)->nullable();
                $table->integer('pos_x')->default(0);
                $table->integer('pos_y')->default(0);
                $table->string('shape', 20)->default('square');
                $table->boolean('is_active')->default(true)->index();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['vendor_id', 'label'], 'rest_tables_vendor_label_unique');
                $table->index(['vendor_id', 'status'], 'rest_tables_vendor_status_idx');
            });
        }

        // 8. Dining Table Sessions
        if (!Schema::hasTable('table_sessions')) {
            Schema::create('table_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('table_id')->constrained('restaurant_tables')->cascadeOnDelete();
                $table->string('session_code', 32)->unique();
                $table->string('status', 25)->default('open')->index(); // open, awaiting_bill, closed
                $table->unsignedSmallInteger('guest_count')->default(1);
                $table->string('host_guest_name', 100)->nullable();
                $table->unsignedBigInteger('opened_by_user_id')->nullable();
                $table->unsignedBigInteger('closed_by_user_id')->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'table_id', 'status'], 'table_sessions_lookup_idx');
            });
        }

        // 9. Table Status & Reassignment Audit History
        if (!Schema::hasTable('table_status_logs')) {
            Schema::create('table_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('table_id')->constrained('restaurant_tables')->cascadeOnDelete();
                $table->unsignedBigInteger('table_session_id')->nullable()->index();
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30);
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('note', 255)->nullable();
                $table->timestamps();
            });
        }

        // 10. Extend carts, cart_items, orders, and order_items
        if (Schema::hasTable('carts')) {
            Schema::table('carts', function (Blueprint $table) {
                if (!Schema::hasColumn('carts', 'table_session_id')) {
                    $table->unsignedBigInteger('table_session_id')->nullable()->after('session_id')->index();
                }
            });
        }

        if (Schema::hasTable('cart_items')) {
            Schema::table('cart_items', function (Blueprint $table) {
                if (!Schema::hasColumn('cart_items', 'table_session_id')) {
                    $table->unsignedBigInteger('table_session_id')->nullable()->after('vendor_id')->index();
                }
                if (!Schema::hasColumn('cart_items', 'allergy_notes')) {
                    $table->text('allergy_notes')->nullable()->after('special_instructions');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $orderCols = [
                    'branch_id' => fn () => $table->unsignedBigInteger('branch_id')->nullable()->after('vendor_id')->index(),
                    'table_id' => fn () => $table->unsignedBigInteger('table_id')->nullable()->after('branch_id')->index(),
                    'table_session_id' => fn () => $table->unsignedBigInteger('table_session_id')->nullable()->after('table_id')->index(),
                    'service_mode' => fn () => $table->string('service_mode', 25)->nullable()->after('order_type')->index(),
                    'is_scheduled' => fn () => $table->boolean('is_scheduled')->default(false)->after('service_mode'),
                    'scheduled_for' => fn () => $table->timestamp('scheduled_for')->nullable()->after('is_scheduled')->index(),
                    'priority' => fn () => $table->string('priority', 20)->default('normal')->after('food_fulfillment_stage'),
                    'allergy_notes' => fn () => $table->text('allergy_notes')->nullable()->after('kitchen_notes'),
                    'allergy_acknowledged_at' => fn () => $table->timestamp('allergy_acknowledged_at')->nullable()->after('allergy_notes'),
                    'allergy_acknowledged_by' => fn () => $table->unsignedBigInteger('allergy_acknowledged_by')->nullable()->after('allergy_acknowledged_at'),
                    'service_charge_amount' => fn () => $table->integer('service_charge_amount')->default(0)->after('packaging_amount'),
                    'tip_amount' => fn () => $table->integer('tip_amount')->default(0)->after('service_charge_amount'),
                    'bill_status' => fn () => $table->string('bill_status', 25)->default('unbilled')->after('payment_status')->index(),
                    'served_at' => fn () => $table->timestamp('served_at')->nullable()->after('ready_at'),
                    'completed_at' => fn () => $table->timestamp('completed_at')->nullable()->after('delivered_at'),
                ];
                foreach ($orderCols as $col => $def) {
                    if (!Schema::hasColumn('orders', $col)) {
                        $def();
                    }
                }
            });
        }

        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                $itemCols = [
                    'kitchen_station_id' => fn () => $table->unsignedBigInteger('kitchen_station_id')->nullable()->after('product_id')->index(),
                    'kds_status' => fn () => $table->string('kds_status', 25)->default('queued')->after('special_instructions')->index(),
                    'kds_started_at' => fn () => $table->timestamp('kds_started_at')->nullable()->after('kds_status'),
                    'kds_ready_at' => fn () => $table->timestamp('kds_ready_at')->nullable()->after('kds_started_at'),
                    'kds_served_at' => fn () => $table->timestamp('kds_served_at')->nullable()->after('kds_ready_at'),
                    'modified_after_kitchen' => fn () => $table->boolean('modified_after_kitchen')->default(false)->after('kds_served_at'),
                    'modification_note' => fn () => $table->string('modification_note', 255)->nullable()->after('modified_after_kitchen'),
                ];
                foreach ($itemCols as $col => $def) {
                    if (!Schema::hasColumn('order_items', $col)) {
                        $def();
                    }
                }
            });
        }

        // 11. Kitchen Ticket Events (Immutable KDS Modification & Bump Audit)
        if (!Schema::hasTable('kitchen_ticket_events')) {
            Schema::create('kitchen_ticket_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->unsignedBigInteger('order_item_id')->nullable()->index();
                $table->unsignedBigInteger('kitchen_station_id')->nullable()->index();
                $table->string('event_type', 40)->index();
                $table->json('payload_json')->nullable();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->timestamps();
            });
        }

        // 12. Waiter Calling & Table Service Requests
        if (!Schema::hasTable('service_requests')) {
            Schema::create('service_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('table_id')->constrained('restaurant_tables')->cascadeOnDelete();
                $table->unsignedBigInteger('table_session_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('request_type', 40)->index(); // waiter, water, cutlery, napkins, plates, bill, order_help, custom
                $table->string('custom_message', 255)->nullable();
                $table->string('urgency', 20)->default('normal');
                $table->string('status', 25)->default('pending')->index(); // pending, acknowledged, in_progress, resolved, cancelled
                $table->string('guest_identifier', 80)->nullable();
                $table->unsignedBigInteger('handled_by_user_id')->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'status', 'created_at'], 'svc_reqs_vendor_status_idx');
            });
        }

        // 13. Restaurant Bills, Split Payments, Refunds & Receipts
        if (!Schema::hasTable('restaurant_bills')) {
            Schema::create('restaurant_bills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->unsignedBigInteger('table_session_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('bill_number', 40)->unique();
                $table->string('status', 25)->default('open')->index(); // open, partially_paid, paid, void
                $table->bigInteger('subtotal_paise')->default(0);
                $table->bigInteger('discount_paise')->default(0);
                $table->bigInteger('tax_paise')->default(0);
                $table->bigInteger('service_charge_paise')->default(0);
                $table->bigInteger('tip_paise')->default(0);
                $table->bigInteger('total_paise')->default(0);
                $table->bigInteger('paid_paise')->default(0);
                $table->bigInteger('refunded_paise')->default(0);
                $table->string('split_mode', 25)->default('none'); // none, equal, by_item, custom
                $table->json('split_config_json')->nullable();
                $table->json('tip_allocation_json')->nullable();
                $table->json('snapshot_json')->nullable();
                $table->unsignedBigInteger('created_by_user_id')->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'status'], 'rest_bills_vendor_status_idx');
            });
        }

        if (!Schema::hasTable('bill_payments')) {
            Schema::create('bill_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bill_id')->constrained('restaurant_bills')->cascadeOnDelete();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('guest_name', 80)->nullable();
                $table->string('payment_method', 30); // cash, upi, card, bank_transfer, phonepe, pay_at_counter, pay_at_table
                $table->integer('amount_paise'); // applied toward bill total (excluding tip or combined via bill)
                $table->integer('tip_paise')->default(0);
                $table->string('status', 25)->default('pending')->index(); // pending, succeeded, failed, cancelled, refunded
                $table->string('provider_reference', 120)->nullable();
                $table->string('idempotency_key', 80)->nullable()->index();
                $table->json('allocated_items_json')->nullable();
                $table->unsignedBigInteger('recorded_by_user_id')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->index(['bill_id', 'status'], 'bill_payments_bill_status_idx');
            });
        }

        if (!Schema::hasTable('bill_refunds')) {
            Schema::create('bill_refunds', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bill_id')->constrained('restaurant_bills')->cascadeOnDelete();
                $table->unsignedBigInteger('bill_payment_id')->nullable()->index();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->integer('amount_paise');
                $table->string('reason', 255);
                $table->string('status', 25)->default('completed');
                $table->string('provider_reference', 120)->nullable();
                $table->unsignedBigInteger('refunded_by_user_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('restaurant_receipts')) {
            Schema::create('restaurant_receipts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('bill_id')->nullable()->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('receipt_number', 40)->unique();
                $table->string('recipient_email', 160)->nullable();
                $table->string('delivery_channel', 20)->default('print'); // print, email, download
                $table->string('delivery_status', 25)->default('generated'); // generated, sent, failed
                $table->text('delivery_error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->unsignedBigInteger('sent_by_user_id')->nullable();
                $table->json('payload_json')->nullable();
                $table->timestamps();
            });
        }

        // 14. Restaurant Staff & Role-Based Permissions
        if (!Schema::hasTable('restaurant_staff')) {
            Schema::create('restaurant_staff', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role', 30)->index(); // owner, manager, cashier, waiter, kitchen_manager, kitchen_staff, delivery_staff, accountant
                $table->json('permissions_json')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedBigInteger('invited_by_user_id')->nullable();
                $table->timestamp('deactivated_at')->nullable();
                $table->timestamps();

                $table->unique(['vendor_id', 'user_id'], 'rest_staff_vendor_user_unique');
            });
        }

        // 15. Inventory, Recipes & Auditable Movements
        if (!Schema::hasTable('ingredients')) {
            Schema::create('ingredients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('name', 120);
                $table->string('unit', 20)->default('kg'); // g, kg, ml, l, pcs
                $table->decimal('current_stock', 12, 3)->default(0);
                $table->decimal('low_stock_threshold', 12, 3)->default(5);
                $table->integer('cost_per_unit_paise')->default(0);
                $table->string('supplier_name', 120)->nullable();
                $table->string('supplier_contact', 80)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['vendor_id', 'is_active'], 'ingredients_vendor_active_idx');
            });
        }

        if (!Schema::hasTable('menu_item_ingredients')) {
            Schema::create('menu_item_ingredients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
                $table->decimal('quantity_required', 12, 3);
                $table->timestamps();

                $table->unique(['product_id', 'ingredient_id'], 'menu_item_ing_unique');
            });
        }

        if (!Schema::hasTable('inventory_movements')) {
            Schema::create('inventory_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('movement_type', 30)->index(); // adjustment, purchase, waste, spoilage, order_consumption, order_restoration
                $table->decimal('quantity_delta', 12, 3);
                $table->decimal('balance_after', 12, 3);
                $table->integer('unit_cost_paise')->nullable();
                $table->string('note', 255)->nullable();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->timestamps();
            });
        }

        // 16. Table Reservations
        if (!Schema::hasTable('restaurant_reservations')) {
            Schema::create('restaurant_reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->unsignedBigInteger('table_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('reservation_code', 24)->unique();
                $table->string('customer_name', 100);
                $table->string('customer_phone', 25);
                $table->string('customer_email', 160)->nullable();
                $table->unsignedSmallInteger('party_size')->default(2);
                $table->timestamp('reserved_for')->index();
                $table->unsignedSmallInteger('duration_minutes')->default(90);
                $table->string('seating_preference', 60)->nullable();
                $table->string('status', 25)->default('pending')->index(); // pending, confirmed, seated, completed, cancelled, no_show
                $table->text('customer_notes')->nullable();
                $table->text('staff_notes')->nullable();
                $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'reserved_for', 'status'], 'rest_res_vendor_time_idx');
            });
        }

        // 17. Optional Table Games & Engagement (Decoupled from ordering & billing)
        if (!Schema::hasTable('restaurant_game_sessions')) {
            Schema::create('restaurant_game_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('table_session_id')->constrained('table_sessions')->cascadeOnDelete();
                $table->string('game_type', 30)->default('trivia');
                $table->string('status', 25)->default('active'); // active, completed
                $table->json('questions_json')->nullable();
                $table->string('reward_note', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('restaurant_game_scores')) {
            Schema::create('restaurant_game_scores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('game_session_id')->constrained('restaurant_game_sessions')->cascadeOnDelete();
                $table->string('guest_name', 60);
                $table->integer('score')->default(0);
                $table->integer('answers_count')->default(0);
                $table->timestamps();
            });
        }

        // 18. Optional Auditable Loyalty Points Ledger
        if (!Schema::hasTable('loyalty_transactions')) {
            Schema::create('loyalty_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->integer('points_delta');
                $table->integer('balance_after');
                $table->string('type', 25); // earned, redeemed, adjusted, expired
                $table->string('note', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('restaurant_game_scores');
        Schema::dropIfExists('restaurant_game_sessions');
        Schema::dropIfExists('restaurant_reservations');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('menu_item_ingredients');
        Schema::dropIfExists('ingredients');
        Schema::dropIfExists('restaurant_staff');
        Schema::dropIfExists('restaurant_receipts');
        Schema::dropIfExists('bill_refunds');
        Schema::dropIfExists('bill_payments');
        Schema::dropIfExists('restaurant_bills');
        Schema::dropIfExists('service_requests');
        Schema::dropIfExists('kitchen_ticket_events');
        Schema::dropIfExists('table_status_logs');
        Schema::dropIfExists('table_sessions');
        Schema::dropIfExists('restaurant_tables');
        Schema::dropIfExists('restaurant_areas');
        Schema::dropIfExists('kitchen_stations');
        Schema::dropIfExists('restaurant_branches');
    }
};
