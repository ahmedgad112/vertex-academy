<?php

namespace App\Console\Commands;

use App\Models\Course;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('courses:close-ended')]
#[Description('Mark running courses whose end date has passed as ended')]
class CloseEndedCourses extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $closed = Course::closeEnded();

        $this->info("{$closed} course(s) marked as ended.");

        return self::SUCCESS;
    }
}
