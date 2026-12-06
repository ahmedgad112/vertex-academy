<?php

namespace App\Console\Commands;

use App\Support\ActivityLogBackfill;
use Illuminate\Console\Command;

class ActivityLogBackfillCommand extends Command
{
    protected $signature = 'activity-log:backfill {--force : Run even if activity logs already exist}';

    protected $description = 'Backfill activity logs from existing courses, enrollments, certificates, and site items';

    public function handle(): int
    {
        $result = ActivityLogBackfill::run(onlyIfEmpty: ! $this->option('force'));

        if ($result['skipped']) {
            $this->info('Activity log already has entries; skipped. Use --force to rebuild after truncating.');

            return self::SUCCESS;
        }

        $this->info("Backfilled {$result['created']} activity log entries.");

        return self::SUCCESS;
    }
}
