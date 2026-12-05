<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;

class RecalculateBatchProgress
{
    /**
     * Derive each batch student's course progress from attendance:
     * attended sessions (present + late) ÷ distinct session dates × 100.
     *
     * Progress is written to enrollments for every course linked to the batch.
     *
     * @return int Number of enrollments updated
     */
    public function handle(Batch $batch): int
    {
        $batch->loadMissing('courses:id');

        $totalSessions = (int) AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->selectRaw('count(distinct session_date) as aggregate')
            ->value('aggregate');

        $courseIds = $batch->courseIds();

        if ($totalSessions === 0 || $courseIds === []) {
            return 0;
        }

        $userIds = StudentProfile::query()
            ->where('batch_id', $batch->id)
            ->pluck('user_id');

        if ($userIds->isEmpty()) {
            return 0;
        }

        $attendedByUser = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->whereIn('user_id', $userIds)
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])
            ->select('user_id', DB::raw('count(*) as attended'))
            ->groupBy('user_id')
            ->pluck('attended', 'user_id');

        $updated = 0;

        foreach ($userIds as $userId) {
            $attended = (int) ($attendedByUser[$userId] ?? 0);
            $percent = (int) round(($attended / $totalSessions) * 100);
            $percent = min(100, max(0, $percent));

            foreach ($courseIds as $courseId) {
                $enrollment = Enrollment::query()
                    ->where('user_id', $userId)
                    ->where('course_id', $courseId)
                    ->first();

                if ($enrollment === null || ! $enrollment->status->unlocksAccess()) {
                    continue;
                }

                $enrollment->forceFill([
                    'progress_percent' => $percent,
                    'status' => $percent >= 100 ? EnrollmentStatus::Completed : EnrollmentStatus::Active,
                ])->save();

                $updated++;
            }
        }

        return $updated;
    }
}
