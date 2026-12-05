<?php

namespace App\Http\Controllers\Student;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    /**
     * Attendance history and progress for the signed-in student's current batch.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->studentProfile()->with('batch.courses:id,title,slug')->first();
        $batch = $profile?->batch;

        if ($batch === null) {
            return Inertia::render('Student/Attendance/Index', [
                'batch' => null,
                'course' => null,
                'courses' => [],
                'summary' => null,
                'records' => [],
                'enrollment' => null,
            ]);
        }

        $records = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->where('user_id', $user->id)
            ->orderByDesc('session_date')
            ->get();

        $totalSessions = (int) AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->selectRaw('count(distinct session_date) as aggregate')
            ->value('aggregate');

        $attended = $records->filter(fn (AttendanceRecord $record) => $record->status->countsAsAttended())->count();

        $courseIds = $batch->courseIds();
        $primaryCourse = $batch->courses->first();

        $enrollment = $courseIds !== []
            ? Enrollment::query()
                ->where('user_id', $user->id)
                ->whereIn('course_id', $courseIds)
                ->orderByDesc('progress_percent')
                ->first()
            : null;

        return Inertia::render('Student/Attendance/Index', [
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->name,
            ],
            'course' => $primaryCourse ? [
                'id' => $primaryCourse->id,
                'title' => $primaryCourse->title,
                'slug' => $primaryCourse->slug,
            ] : null,
            'courses' => $batch->courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
            ])->values(),
            'summary' => [
                'total_sessions' => $totalSessions,
                'attended' => $attended,
                'present' => $records->where('status', AttendanceStatus::Present)->count(),
                'late' => $records->where('status', AttendanceStatus::Late)->count(),
                'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
                'progress_percent' => $enrollment?->progress_percent ?? ($totalSessions > 0 ? (int) round(($attended / $totalSessions) * 100) : 0),
            ],
            'enrollment' => $enrollment ? [
                'status' => $enrollment->status->value,
                'status_label' => $enrollment->status->label(),
                'progress_percent' => $enrollment->progress_percent ?? 0,
            ] : null,
            'records' => $records->map(fn (AttendanceRecord $record) => [
                'id' => $record->id,
                'session_date' => $record->session_date->toDateString(),
                'status' => $record->status->value,
                'status_label' => $record->status->label(),
            ]),
        ]);
    }
}
