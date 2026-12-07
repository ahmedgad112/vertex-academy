<?php

namespace App\Actions\Courses;

use App\Enums\ActivityAction;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveStudentFromCourse
{
    /**
     * Remove a learner from the course permanently and delete their course certificate if any.
     */
    public function handle(Course $course, User $user): void
    {
        $enrollment = Enrollment::query()
            ->where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->first();

        if ($enrollment === null) {
            throw ValidationException::withMessages([
                'user_id' => __('admin.courses.unenroll.not_enrolled'),
            ]);
        }

        DB::transaction(function () use ($course, $user, $enrollment): void {
            Certificate::query()
                ->where('course_id', $course->id)
                ->where('user_id', $user->id)
                ->delete();

            $enrollment->delete();
        });

        ActivityLogger::record(
            ActivityAction::EnrollmentRemoved,
            'course',
            (string) $course->id,
            trim($user->name.' · '.$course->title),
            [
                'student_id' => $user->id,
                'student_name' => $user->name,
                'course_id' => $course->id,
                'course_title' => $course->title,
            ],
        );
    }
}
