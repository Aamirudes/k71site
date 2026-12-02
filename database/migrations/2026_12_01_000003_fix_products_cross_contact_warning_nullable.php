<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'cross_contact_warning')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('cross_contact_warning', 500)->nullable()->default(null)->change();
            });

            DB::table('products')
                ->whereIn('cross_contact_warning', ['0', '1', 0, 1])
                ->update(['cross_contact_warning' => null]);
        }

        if (Schema::hasTable('vendor_settings')) {
            Schema::table('vendor_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('vendor_settings', 'wifi_ssid')) {
                    $table->string('wifi_ssid', 80)->nullable()->after('loyalty_enabled');
                }
                if (!Schema::hasColumn('vendor_settings', 'wifi_password')) {
                    $table->string('wifi_password', 80)->nullable()->after('wifi_ssid');
                }
            });
        }
    }

    public function down(): void
    {
        // Keep nullable cross_contact_warning safely
    }
};
