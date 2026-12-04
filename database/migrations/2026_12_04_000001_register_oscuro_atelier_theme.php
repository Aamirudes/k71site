<?php

use App\Services\Storefront\ThemeMarketplaceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('storefront_themes')) {
            return;
        }

        // Safely & idempotently register Oscuro Atelier without touching any existing theme or vendor assignment
        app(ThemeMarketplaceService::class)->syncThemesToDatabase();
    }

    public function down(): void
    {
        // Non-destructive: theme remains manageable via Admin Theme Center
    }
};
