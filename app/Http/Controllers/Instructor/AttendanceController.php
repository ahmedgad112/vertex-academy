<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Attendance\SaveBatchAttendance;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\SaveBatchAttendanceRequest;
use App\Http\Requests\Instructor\UpsertAttendanceRecordRequest;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request, Course $course): Response
    {
        Gate::authorize('manageContent', $course);

        $batches = $course->batches()
            ->withCount('studentProfiles')
            ->orderBy('number')
            ->get()
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'number' => $batch->number,
                'students_count' => $batch->student_profiles_count,
            ]);

        return Inertia::render('Instructor/Attendance/Index', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
            ],
            'batches' => $batches,
        ]);
    }

    public function show(Request $request, Batch $batch): Response
    {
        $batch->load(['courses:id,title']);
        Gate::authorize('mark', [AttendanceRecord::class, $batch]);

        $sessionDate = $request->string('session_date')->toString() ?: now()->toDateString();

        $students = User::query()
            ->whereHas('studentProfile', fn ($query) => $query->where('batch_id', $batch->id))
            ->with('studentProfile:id,user_id,id_passport')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $existing = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->whereDate('session_date', $sessionDate)
            ->pluck('status', 'user_id');

        $sessions = AttendanceRecord::query()
            ->where('batch_id', $batch->id)
            ->select('session_date')
            ->distinct()
            ->orderByDesc('session_date')
            ->pluck('session_date')
            ->map(fn ($date) => $date->toDateString())
            ->values();

        $primaryCourse = $batch->courses->first();

        return Inertia::render('Instructor/Attendance/Register', [
            'course' => [
                'id' => $primaryCourse?->id,
                'title' => $primaryCourse?->title,
            ],
            'courses' => $batch->courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])->values(),
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->name,
                'number' => $batch->number,
            ],
            'session_date' => $sessionDate,
            'sessions' => $sessions,
            'statuses' => collect(AttendanceStatus::cases())->map(fn (AttendanceStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
            'students' => $students->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'id_passport' => $student->studentProfile?->id_passport,
                'status' => $existing[$student->id]?->value ?? AttendanceStatus::Present->value,
            ]),
        ]);
    }

    public function store(
        SaveBatchAttendanceRequest $request,
        Batch $batch,
        SaveBatchAttendance $saver,
    ): RedirectResponse|JsonResponse {
        $batch->load(['courses:id,title']);
        Gate::authorize('mark', [AttendanceRecord::class, $batch]);

        $result = $saver->handle(
            $batch,
            $request->validated('session_date'),
            $request->validated('records'),
            $request->user(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => $result['saved'],
                'progress_updated' => $result['progress_updated'],
                'message' => __('attendance.flash.saved', [
                    'saved' => $result['saved'],
                    'progress' => $result['progress_updated'],
                ]),
            ]);
        }

        return back()->with('success', __('attendance.flash.saved', [
            'saved' => $result['saved'],
            'progress' => $result['progress_updated'],
        ]));
    }

    public function upsert(
        UpsertAttendanceRecordRequest $request,
        Batch $batch,
        SaveBatchAttendance $saver,
    ): JsonResponse {
        $batch->load(['courses:id,title']);
        Gate::authorize('mark', [AttendanceRecord::class, $batch]);

        $result = $saver->handle(
            $batch,
            $request->validated('session_date'),
            [[
                'user_id' => $request->integer('user_id'),
                'status' => $request->validated('status'),
            ]],
            $request->user(),
        );

        return response()->json([
            'saved' => $result['saved'],
            'progress_updated' => $result['progress_updated'],
            'user_id' => $request->integer('user_id'),
            'status' => $request->validated('status'),
            'session_date' => $request->validated('session_date'),
            'message' => __('attendance.autosave.saved'),
        ]);
    }
}
