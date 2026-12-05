<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Concerns\RedirectsToCourseContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\CourseWeekRequest;
use App\Models\Course;
use App\Models\CourseWeek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseWeekController extends Controller
{
    use RedirectsToCourseContent;

    public function store(CourseWeekRequest $request, Course $course): RedirectResponse
    {
        $course->weeks()->create([
            'instructor_id' => $request->user()->id,
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'position' => ((int) $course->weeks()->max('position')) + 1,
        ]);

        return $this->backToCourseContent($request, $course->id, __('instructor.flash.week_created'));
    }

    public function update(CourseWeekRequest $request, CourseWeek $week): RedirectResponse
    {
        $week->update($request->validated());

        return $this->backToCourseContent($request, $week->course_id, __('instructor.flash.week_updated'));
    }

    public function destroy(Request $request, CourseWeek $week): RedirectResponse
    {
        Gate::authorize('manage', $week);

        $week->purgeFiles();
        $week->delete();

        return $this->backToCourseContent($request, $week->course_id, __('instructor.flash.week_deleted'));
    }
}
