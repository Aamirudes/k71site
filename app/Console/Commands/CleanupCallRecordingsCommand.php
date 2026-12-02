<?php

namespace App\Console\Commands;

use App\Services\CallRecordingService;
use Illuminate\Console\Command;

class CleanupCallRecordingsCommand extends Command
{
    protected $signature = 'calls:cleanup-recordings';

    protected $description = 'Purge expired private call recordings and abandoned temporary upload chunks.';

    public function handle(CallRecordingService $recordingService): int
    {
        $stats = $recordingService->cleanupExpiredAndAbandoned();
        $this->info(sprintf(
            'Cleanup complete: %d expired recordings deleted, %d abandoned upload sessions purged.',
            $stats['expired_recordings'],
            $stats['expired_uploads']
        ));

        return self::SUCCESS;
    }
}
