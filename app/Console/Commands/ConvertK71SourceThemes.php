<?php

namespace App\Console\Commands;

use App\Services\Storefront\Engine\ThemeSourceConverterService;
use App\Services\Storefront\ThemeMarketplaceService;
use App\Services\Storefront\ThemeTaxonomySeederService;
use Illuminate\Console\Command;

class ConvertK71SourceThemes extends Command
{
    protected $signature = 'k71:convert-themes';
    protected $description = 'Convert K71 HTML source designs into structured Component Engine JSON definitions and sync thumbnails.';

    public function handle(
        ThemeTaxonomySeederService $taxonomy,
        ThemeMarketplaceService $marketplace,
        ThemeSourceConverterService $converter
    ): int {
        $taxonomy->seed();
        $marketplace->syncThemesToDatabase(true);
        $stats = $converter->convertAllFromDatabaseAndDisk();

        $this->info("Converted {$stats['converted']}/{$stats['total']} themes into Component Engine definitions ({$stats['flagships']} curated flagships, {$stats['thumbnails_linked']} archive thumbnails linked).");
        return self::SUCCESS;
    }
}
