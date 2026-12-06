<?php

namespace App\Actions\Attendance;

use App\Enums\ActivityAction;
use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaveBatchAttendance
{
    /**
     * Upsert attendance for every student in the batch on one session date, then
     * recalculate course progress from the attendance ratio.
     *
     * @param  array<int, array{user_id: int, status: string}>  $records
     * @return array{saved: int, progress_updated: int}
     */
    public function handle(Batch $batch, Carbon|string $sessionDate, array $records, User $marker): array
    {
        $date = Carbon::parse($sessionDate)->toDateString();
        $studentIds = StudentProfile::query()
            ->where('batch_id', $batch->id)
            ->pluck('user_id')
            ->all();

        $allowed = array_flip($studentIds);
        $saved = 0;

        DB::transaction(function () use ($batch, $date, $records, $marker, $allowed, &$saved): void {
            foreach ($records as $record) {
                $userId = (int) $record['user_id'];

                if (! isset($allowed[$userId])) {
                    continue;
                }

                $status = AttendanceStatus::from($record['status']);

                $existing = AttendanceRecord::query()
                    ->where('user_id', $userId)
                    ->where('batch_id', $batch->id)
                    ->whereDate('session_date', $date)
                    ->first();

                if ($existing !== null) {
                    $existing->forceFill([
                        'status' => $status,
                        'marked_by' => $marker->id,
                    ])->save();
                } else {
                    AttendanceRecord::query()->create([
                        'user_id' => $userId,
                        'batch_id' => $batch->id,
                        'session_date' => $date,
                        'status' => $status,
                        'marked_by' => $marker->id,
                    ]);
                }

                $saved++;
            }
        });

        $progressUpdated = app(RecalculateBatchProgress::class)->handle($batch);

        if ($saved > 0) {
            ActivityLogger::record(
                ActivityAction::AttendanceSaved,
                'batch',
                (string) $batch->id,
                $batch->name,
                [
                    'session_date' => $date,
                    'saved' => $saved,
                    'progress_updated' => $progressUpdated,
                ],
                $marker,
            );
        }

        return [
            'saved' => $saved,
            'progress_updated' => $progressUpdated,
        ];
    }
}
