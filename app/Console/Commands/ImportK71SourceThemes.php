<?php

namespace App\Console\Commands;

use App\Services\Storefront\ThemeSourceImportService;
use Illuminate\Console\Command;

class ImportK71SourceThemes extends Command
{
    protected $signature = 'k71:import-source-themes {--source= : Directory path containing HTML theme files} {--limit= : Optional limit}';
    protected $description = 'Inventory, deduplicate, and import HTML theme designs from K71 web themes archive into the Theme Marketplace';

    public function handle(ThemeSourceImportService $importer): int
    {
        $source = (string) ($this->option('source') ?: (is_dir(base_path('K71 web themes')) ? base_path('K71 web themes') : base_path('themes/_html_sources')));
        if (!is_dir($source)) {
            $this->error("Source directory not found: {$source}");
            return self::FAILURE;
        }

        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $this->info("Importing K71 HTML source themes from: {$source}");
        $stats = $importer->importFromDirectory($source, null, $limit);

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total HTML files scanned', $stats['total']],
                ['Distinct themes converted', $stats['converted']],
                ['Exact duplicates recorded', $stats['duplicates']],
                ['Errors', $stats['errors']],
            ]
        );

        foreach ($stats['items'] as $item) {
            if (($item['status'] ?? '') === 'duplicate') {
                $this->line("  [DUP] {$item['file']} == {$item['duplicate_of']}");
            } elseif (($item['status'] ?? '') === 'error') {
                $this->error("  [ERR] {$item['file']}: {$item['message']}");
            }
        }

        return self::SUCCESS;
    }
}
