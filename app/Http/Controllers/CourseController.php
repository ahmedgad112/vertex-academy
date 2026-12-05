<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Support\CoursePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    /**
     * Public listing of published courses, optionally filtered by type.
     */
    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString();

        $courses = Course::query()
            ->published()
            ->with('instructor')
            ->withCount('enrollments')
            ->when(
                $type !== '' && CourseType::tryFrom($type),
                fn ($query) => $query->where('type', $type),
            )
            ->latest('published_at')
            ->get()
            ->map(fn (Course $course) => CoursePresenter::toArray($course))
            ->values();

        $grouped = [
            'free' => $courses->where('type', CourseType::Free->value)->values()->all(),
            'short' => $courses->where('type', CourseType::Short->value)->values()->all(),
            'paid' => $courses->where('type', CourseType::Paid->value)->values()->all(),
        ];

        return Inertia::render('Public/CoursesIndex', [
            'courses' => $courses->all(),
            'grouped' => $grouped,
            'filters' => [
                'type' => $type !== '' ? $type : null,
            ],
            'types' => collect(CourseType::cases())->map(fn (CourseType $case) => [
                'value' => $case->value,
                'label' => $case->label(),
            ])->values()->all(),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }

    /**
     * Public course detail for visitors (published courses only).
     */
    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->status === CourseStatus::Published, 404);

        $course->load('instructor');

        return Inertia::render('Public/CourseShow', [
            'course' => CoursePresenter::toArray($course),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'catalogHref' => $request->user()?->isStudent()
                ? route('student.courses.show', $course->slug)
                : route('login'),
        ]);
    }
}
