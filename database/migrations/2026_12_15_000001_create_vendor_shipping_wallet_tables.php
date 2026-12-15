<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vendors') && !Schema::hasColumn('vendors', 'shipping_wallet_balance_paise')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->bigInteger('shipping_wallet_balance_paise')->default(0)->after('status');
            });
        }

        if (!Schema::hasTable('vendor_shipping_wallet_topups')) {
            Schema::create('vendor_shipping_wallet_topups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->unsignedBigInteger('amount_paise');
                $table->unsignedBigInteger('required_rate_paise')->default(0);
                $table->string('utr_number', 60);
                $table->string('proof_screenshot', 500)->nullable();
                $table->string('upi_vpa_used', 120);
                $table->string('status', 30)->default('pending'); // pending, verified, rejected
                $table->string('admin_note', 500)->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'status']);
                $table->index(['status', 'created_at']);
            });
        }

        if (!Schema::hasTable('vendor_shipping_wallet_transactions')) {
            Schema::create('vendor_shipping_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
                $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
                $table->unsignedBigInteger('topup_id')->nullable();
                $table->string('type', 20); // credit, debit
                $table->unsignedBigInteger('amount_paise');
                $table->bigInteger('balance_after_paise');
                $table->string('description', 300);
                $table->json('meta_json')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'created_at']);
                $table->index(['order_id', 'type']);
            });
        }

        if (Schema::hasTable('settings')) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'platform_shipping_upi_id'],
                [
                    'group' => 'shipping',
                    'value' => '9251246505@fam',
                    'type' => 'string',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_shipping_wallet_transactions');
        Schema::dropIfExists('vendor_shipping_wallet_topups');
        if (Schema::hasTable('vendors') && Schema::hasColumn('vendors', 'shipping_wallet_balance_paise')) {
            Schema::table('vendors', function (Blueprint $table) {
                $table->dropColumn('shipping_wallet_balance_paise');
            });
        }
    }
};
