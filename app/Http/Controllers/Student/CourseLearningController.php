<?php

namespace App\Http\Controllers\Student;

use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\Enrollment;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use App\Support\CoursePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseLearningController extends Controller
{
    /**
     * Course content for a student whose enrollment is unlocked (free or paid).
     */
    public function __invoke(Request $request, Course $course): Response|RedirectResponse
    {
        abort_unless(in_array($course->status, [CourseStatus::Published, CourseStatus::Ended], true), 404);

        $enrollment = Enrollment::query()
            ->where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->first();

        if ($enrollment === null || ! $enrollment->isUnlocked()) {
            return redirect()->route('student.courses.show', $course);
        }

        $course->load(['instructor', 'weeks.lectures.materials']);

        return Inertia::render('Student/Learn/Show', [
            'course' => CoursePresenter::toArray($course, $enrollment),
            'certificateUrl' => Certificate::query()
                ->published()
                ->where('user_id', $request->user()->id)
                ->where('course_id', $course->id)
                ->exists()
                ? route('student.courses.certificate', $course)
                : null,
            'weeks' => $course->weeks->map(fn (CourseWeek $week) => [
                'id' => $week->id,
                'title' => $week->title,
                'lectures' => $week->lectures->map(fn (Lecture $lecture) => [
                    'id' => $lecture->id,
                    'title' => $lecture->title,
                    'description' => $lecture->description,
                    'is_free_preview' => $lecture->is_free_preview,
                    'materials' => $lecture->materials->map(fn (LectureMaterial $material) => [
                        'id' => $material->id,
                        'type' => $material->type->value,
                        'type_label' => $material->type->label(),
                        'title' => $material->title,
                        'size_label' => $material->sizeLabel(),
                        'url' => route('materials.show', $material),
                        'download_url' => route('materials.show', [$material, 'download' => 1]),
                    ])->values(),
                ])->values(),
            ])->values(),
        ]);
    }
}
