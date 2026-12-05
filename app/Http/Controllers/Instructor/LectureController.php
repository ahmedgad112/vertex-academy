<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Concerns\RedirectsToCourseContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\LectureRequest;
use App\Models\CourseWeek;
use App\Models\Lecture;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LectureController extends Controller
{
    use RedirectsToCourseContent;

    public function store(LectureRequest $request, CourseWeek $week): RedirectResponse
    {
        $week->lectures()->create([
            ...$request->validated(),
            'position' => ((int) $week->lectures()->max('position')) + 1,
        ]);

        return $this->backToCourseContent($request, $week->course_id, __('instructor.flash.lecture_created'));
    }

    public function update(LectureRequest $request, Lecture $lecture): RedirectResponse
    {
        $lecture->update($request->validated());

        return $this->backToCourseContent($request, $lecture->week->course_id, __('instructor.flash.lecture_updated'));
    }

    public function destroy(Request $request, Lecture $lecture): RedirectResponse
    {
        $courseId = $lecture->week->course_id;

        Gate::authorize('manage', $lecture->week);

        $lecture->purgeFiles();
        $lecture->delete();

        return $this->backToCourseContent($request, $courseId, __('instructor.flash.lecture_deleted'));
    }
}
