<?php

namespace App\Console\Commands;

use App\Actions\Courses\MarkBatchEnrollmentsCompleted;
use App\Models\Batch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('batches:mark-complete {--batch=1 : Batch number} {--course= : Optional course slug to disambiguate}')]
#[Description('Set enrollments for a batch to 100% progress and completed status')]
class MarkBatchProgressComplete extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(MarkBatchEnrollmentsCompleted $action): int
    {
        $query = Batch::query()->where('number', (int) $this->option('batch'));

        if (filled($this->option('course'))) {
            $query->whereHas('courses', fn ($course) => $course->where('slug', $this->option('course')));
        }

        $batch = $query->with('courses:id,title,slug')->first();

        if ($batch === null) {
            $this->error('Batch not found.');

            return self::FAILURE;
        }

        $result = $action->handle($batch);

        $courseTitles = $batch->courses->pluck('title')->filter()->implode(' · ') ?: '—';
        $this->info("Batch {$batch->name} · {$courseTitles}");
        $this->info("Updated: {$result['updated']}");
        $this->info("Already complete: {$result['already_complete']}");
        $this->info("Missing enrollment: {$result['missing_enrollment']}");

        return self::SUCCESS;
    }
}
