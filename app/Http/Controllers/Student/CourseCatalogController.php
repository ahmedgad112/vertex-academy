<?php

namespace App\Http\Controllers\Student;

use App\Enums\CourseType;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use App\Support\CoursePresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString();
        $search = trim($request->string('q')->toString());

        $enrollments = Enrollment::query()
            ->where('user_id', $request->user()->id)
            ->get()
            ->keyBy('course_id');

        $courses = Course::query()
            ->published()
            ->with('instructor')
            ->when(
                $type !== '' && CourseType::tryFrom($type),
                fn ($query) => $query->where('type', $type),
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('summary', 'like', "%{$search}%");
                });
            })
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString()
            ->through(function (Course $course) use ($enrollments) {
                return CoursePresenter::toArray($course, $enrollments->get($course->id));
            });

        return Inertia::render('Student/Catalog/Index', [
            'courses' => $courses,
            'filters' => [
                'type' => $type !== '' ? $type : null,
                'q' => $search !== '' ? $search : null,
            ],
            'types' => collect(CourseType::cases())->map(fn (CourseType $item) => [
                'value' => $item->value,
                'label' => $item->label(),
            ]),
        ]);
    }

    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->status->value === 'published', 404);

        $enrollment = Enrollment::query()
            ->where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->first();

        return Inertia::render('Student/Catalog/Show', [
            'course' => CoursePresenter::toArray($course->load('instructor'), $enrollment),
            'previews' => $enrollment?->isUnlocked() ? [] : $this->previewLectures($course),
        ]);
    }

    /**
     * Before enrolling (or paying) a student only gets the course details and
     * the lectures the instructor marked as a free preview.
     *
     * @return list<array<string, mixed>>
     */
    protected function previewLectures(Course $course): array
    {
        return Lecture::query()
            ->whereHas('week', fn ($query) => $query->where('course_id', $course->id))
            ->where('is_free_preview', true)
            ->with('materials')
            ->orderBy('course_week_id')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (Lecture $lecture) => [
                'id' => $lecture->id,
                'title' => $lecture->title,
                'description' => $lecture->description,
                'materials' => $lecture->materials->map(fn (LectureMaterial $material) => [
                    'id' => $material->id,
                    'type' => $material->type->value,
                    'type_label' => $material->type->label(),
                    'title' => $material->title,
                    'size_label' => $material->sizeLabel(),
                    'url' => route('materials.show', $material),
                    'download_url' => route('materials.show', [$material, 'download' => 1]),
                ])->values(),
            ])
            ->values()
            ->all();
    }
}
