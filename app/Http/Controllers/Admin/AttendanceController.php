<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AttendanceController extends Controller
{
    /**
     * Compact student directory for a batch — open a student to see their profile.
     */
    public function show(Batch $batch): Response
    {
        $batch->load(['courses:id,title']);
        Gate::authorize('viewBatch', [AttendanceRecord::class, $batch]);

        $totalSessions = (int) AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->selectRaw('count(distinct session_date) as aggregate')
            ->value('aggregate');

        $students = User::query()
            ->whereHas('studentProfile', fn ($query) => $query->where('batch_id', $batch->id))
            ->with('studentProfile:id,user_id,id_passport,affiliation')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'photo_path']);

        $attendedByUser = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->whereIn('user_id', $students->pluck('id'))
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])
            ->selectRaw('user_id, count(*) as attended')
            ->groupBy('user_id')
            ->pluck('attended', 'user_id');

        $statusCounts = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $summary = [
            'sessions' => $totalSessions,
            'students' => $students->count(),
            'present' => (int) ($statusCounts[AttendanceStatus::Present->value] ?? 0),
            'absent' => (int) ($statusCounts[AttendanceStatus::Absent->value] ?? 0),
            'late' => (int) ($statusCounts[AttendanceStatus::Late->value] ?? 0),
        ];

        $availableStudents = User::query()
            ->where('role', UserRole::Learner)
            ->where('is_active', true)
            ->whereNotIn('id', $students->pluck('id'))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
            ])
            ->values();

        return Inertia::render('Admin/Attendance/Show', [
            'courses' => $batch->courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])->values(),
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->name,
                'number' => $batch->number,
            ],
            'summary' => $summary,
            'students' => $students->map(function (User $student) use ($totalSessions, $attendedByUser) {
                $attended = (int) ($attendedByUser[$student->id] ?? 0);
                $rate = $totalSessions > 0 ? (int) round(($attended / $totalSessions) * 100) : 0;

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'photo_url' => $student->photoUrl(),
                    'id_passport' => $student->studentProfile?->id_passport,
                    'affiliation' => $student->studentProfile?->affiliation,
                    'attended' => $attended,
                    'total_sessions' => $totalSessions,
                    'attendance_percent' => $rate,
                ];
            })->values(),
            'availableStudents' => $availableStudents,
        ]);
    }

    /**
     * One student's attendance history and rate inside a batch.
     */
    public function student(Batch $batch, User $user): Response
    {
        $batch->load(['courses:id,title']);
        Gate::authorize('viewBatch', [AttendanceRecord::class, $batch]);

        $belongsToBatch = $user->studentProfile()
            ->where('batch_id', $batch->id)
            ->exists();

        if (! $belongsToBatch || ! $user->hasRole(UserRole::Learner)) {
            throw new NotFoundHttpException;
        }

        $user->loadMissing('studentProfile:id,user_id,id_passport,affiliation,photo_path');

        $totalSessions = (int) AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->selectRaw('count(distinct session_date) as aggregate')
            ->value('aggregate');

        $records = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->where('user_id', $user->id)
            ->orderByDesc('session_date')
            ->get();

        $attended = $records->filter(fn (AttendanceRecord $record) => $record->status->countsAsAttended())->count();
        $progressPercent = $totalSessions > 0 ? (int) round(($attended / $totalSessions) * 100) : 0;

        return Inertia::render('Admin/Attendance/Student', [
            'courses' => $batch->courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])->values(),
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->name,
                'number' => $batch->number,
            ],
            'student' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'photo_url' => $user->photoUrl(),
                'id_passport' => $user->studentProfile?->id_passport,
                'affiliation' => $user->studentProfile?->affiliation,
            ],
            'summary' => [
                'total_sessions' => $totalSessions,
                'attended' => $attended,
                'present' => $records->where('status', AttendanceStatus::Present)->count(),
                'late' => $records->where('status', AttendanceStatus::Late)->count(),
                'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
                'progress_percent' => $progressPercent,
            ],
            'records' => $records->map(fn (AttendanceRecord $record) => [
                'id' => $record->id,
                'session_date' => $record->session_date->toDateString(),
                'status' => $record->status->value,
                'status_label' => $record->status->label(),
            ])->values(),
        ]);
    }
}
