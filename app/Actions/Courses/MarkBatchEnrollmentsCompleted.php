<?php

namespace App\Actions\Courses;

use App\Enums\EnrollmentStatus;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\StudentProfile;

class MarkBatchEnrollmentsCompleted
{
    /**
     * Set every batch student's enrollments (for all linked courses) to 100% / completed.
     *
     * @return array{updated: int, already_complete: int, missing_enrollment: int}
     */
    public function handle(Batch $batch): array
    {
        $batch->loadMissing('courses:id');
        $courseIds = $batch->courseIds();

        $userIds = StudentProfile::query()
            ->where('batch_id', $batch->id)
            ->pluck('user_id');

        if ($userIds->isEmpty() || $courseIds === []) {
            return [
                'updated' => 0,
                'already_complete' => 0,
                'missing_enrollment' => 0,
            ];
        }

        $enrollments = Enrollment::query()
            ->whereIn('course_id', $courseIds)
            ->whereIn('user_id', $userIds)
            ->get();

        $alreadyComplete = $enrollments
            ->filter(fn (Enrollment $enrollment) => (int) $enrollment->progress_percent === 100
                && $enrollment->status === EnrollmentStatus::Completed)
            ->count();

        $updated = Enrollment::query()
            ->whereIn('course_id', $courseIds)
            ->whereIn('user_id', $userIds)
            ->where(function ($query): void {
                $query->where('progress_percent', '!=', 100)
                    ->orWhereNull('progress_percent')
                    ->orWhere('status', '!=', EnrollmentStatus::Completed->value);
            })
            ->update([
                'progress_percent' => 100,
                'status' => EnrollmentStatus::Completed,
            ]);

        $expected = $userIds->count() * count($courseIds);

        return [
            'updated' => $updated,
            'already_complete' => $alreadyComplete,
            'missing_enrollment' => max(0, $expected - $enrollments->count()),
        ];
    }
}
