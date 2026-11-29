<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes uploaded statements older than the retention period (30 days).
 * Files are stored under statements/YYYY-MM-DD/, so whole day folders are
 * removed. Scheduled daily in routes/console.php.
 */
class PruneStatements extends Command
{
    protected $signature = 'statements:prune';

    protected $description = 'Delete uploaded processing statements older than the retention period';

    public function handle(): int
    {
        $disk = Storage::disk(config('forms.statements.disk'));
        $cutoff = now('UTC')->startOfDay()->subDays((int) config('forms.statements.retain_days'));
        $deleted = 0;

        foreach ($disk->directories('statements') as $dir) {
            $day = basename($dir);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
                continue;
            }
            if (Carbon::createFromFormat('Y-m-d', $day, 'UTC')->startOfDay()->lt($cutoff)) {
                $deleted += count($disk->allFiles($dir));
                $disk->deleteDirectory($dir);
            }
        }

        $this->info("Deleted $deleted statement file(s).");

        return self::SUCCESS;
    }
}
