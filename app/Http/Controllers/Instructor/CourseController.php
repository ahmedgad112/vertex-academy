<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\User;
use App\Support\CourseContentPresenter;
use App\Support\CoursePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    /**
     * List only the courses the admin assigned to the signed-in instructor.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Course::class);

        $courses = Course::query()
            ->taughtBy($request->user()->id)
            ->withCount(['enrollments', 'weeks'])
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Course $course) => CoursePresenter::toArray($course));

        return Inertia::render('Instructor/Courses/Index', [
            'courses' => $courses,
        ]);
    }

    /**
     * Content workspace of an assigned course. The instructor gets the full
     * content of the weeks he created; weeks created by co-instructors are
     * returned as locked placeholders without any lectures or files.
     */
    public function show(Request $request, Course $course): Response
    {
        Gate::authorize('manageContent', $course);

        $user = $request->user();

        $course->load(['instructor', 'weeks.owner']);

        $course->weeks->each(fn (CourseWeek $week) => $week->setRelation('course', $course));

        $course->weeks
            ->filter(fn (CourseWeek $week) => $user->can('manage', $week))
            ->load('lectures.materials');

        return Inertia::render('Instructor/Courses/Manage', [
            'course' => CoursePresenter::toArray($course),
            'weeks' => $course->weeks
                ->map(fn (CourseWeek $week) => $this->weekPayload($user, $week))
                ->values(),
            'maxUpload' => CourseContentPresenter::maxUploadLabel(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function weekPayload(User $user, CourseWeek $week): array
    {
        if (! $user->can('manage', $week)) {
            return [
                'id' => $week->id,
                'title' => $week->title,
                'owner_name' => $week->owner?->name,
                'locked' => true,
                'lectures' => [],
            ];
        }

        return CourseContentPresenter::week($week);
    }
}
