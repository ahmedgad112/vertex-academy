<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function show(Request $request, Batch $batch): Response
    {
        $batch->load('course');
        Gate::authorize('viewBatch', [AttendanceRecord::class, $batch]);

        $sessionDate = $request->string('session_date')->toString();

        $sessions = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->select('session_date')
            ->distinct()
            ->orderByDesc('session_date')
            ->pluck('session_date')
            ->map(fn ($date) => $date->toDateString())
            ->values();

        if ($sessionDate === '' && $sessions->isNotEmpty()) {
            $sessionDate = $sessions->first();
        }

        $students = User::query()
            ->whereHas('studentProfile', fn ($query) => $query->where('batch_id', $batch->id))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $records = $sessionDate !== ''
            ? AttendanceRecord::query()
                ->where('batch_id', $batch->id)
                ->whereDate('session_date', $sessionDate)
                ->get()
                ->keyBy('user_id')
            : collect();

        $summary = [
            'sessions' => $sessions->count(),
            'present' => $records->where('status', AttendanceStatus::Present)->count(),
            'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
            'late' => $records->where('status', AttendanceStatus::Late)->count(),
        ];

        return Inertia::render('Admin/Attendance/Show', [
            'course' => [
                'id' => $batch->course?->id,
                'title' => $batch->course?->title,
            ],
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->name,
                'number' => $batch->number,
            ],
            'session_date' => $sessionDate ?: null,
            'sessions' => $sessions,
            'summary' => $summary,
            'students' => $students->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'status' => $records->get($student->id)?->status?->value,
                'status_label' => $records->get($student->id)?->status?->label(),
            ]),
        ]);
    }
}
