<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\CourseWeek;
use App\Models\User;

class CourseWeekPolicy
{
    /**
     * A week (and the lectures and files inside it) belongs to the instructor
     * who created it. Co-instructors of the same course cannot open or change
     * it. Admins can always manage it.
     */
    public function manage(User $user, CourseWeek $week): bool
    {
        if ($user->hasPermission(Permission::ManageCourses)) {
            return true;
        }

        return $user->hasPermission(Permission::ManageOwnCourses)
            && $week->instructor_id === $user->id
            && $week->course->isTaughtBy($user);
    }
}
