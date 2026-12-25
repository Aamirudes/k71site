<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('storefront_themes')) {
            Schema::table('storefront_themes', function (Blueprint $table) {
                if (!Schema::hasColumn('storefront_themes', 'conversion_mode')) {
                    $table->string('conversion_mode', 30)->default('native')->after('source_type');
                }
                if (!Schema::hasColumn('storefront_themes', 'layout_skin')) {
                    $table->string('layout_skin', 60)->nullable()->after('conversion_mode');
                }
                if (!Schema::hasColumn('storefront_themes', 'engine_version')) {
                    $table->string('engine_version', 20)->default('4.0')->after('layout_skin');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('storefront_themes')) {
            Schema::table('storefront_themes', function (Blueprint $table) {
                foreach (['engine_version', 'layout_skin', 'conversion_mode'] as $col) {
                    if (Schema::hasColumn('storefront_themes', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
