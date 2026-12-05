<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ManageCourses)
            || $user->hasPermission(Permission::ManageOwnCourses)
            || $user->hasPermission(Permission::EnrollInPrograms)
            || $user->hasPermission(Permission::AccessLibrary);
    }

    public function view(User $user, Course $course): bool
    {
        if ($user->hasPermission(Permission::ManageCourses)) {
            return true;
        }

        if ($this->isAssignedInstructor($user, $course)) {
            return true;
        }

        return $course->status->value === 'published'
            && (
                $user->hasPermission(Permission::EnrollInPrograms)
                || $user->hasPermission(Permission::AccessLibrary)
            );
    }

    /**
     * Courses are created and priced by the academy admin, who then assigns
     * them to an instructor.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageCourses);
    }

    public function update(User $user, Course $course): bool
    {
        return $user->hasPermission(Permission::ManageCourses);
    }

    public function delete(User $user, Course $course): bool
    {
        return $this->update($user, $course);
    }

    /**
     * Any instructor assigned to the course (and admins) can open its content
     * workspace and add new weeks. What is inside a week is guarded by
     * CourseWeekPolicy.
     */
    public function manageContent(User $user, Course $course): bool
    {
        return $user->hasPermission(Permission::ManageCourses)
            || $this->isAssignedInstructor($user, $course);
    }

    /**
     * Generate, publish, or unpublish certificates for a course.
     * Requires the manage_certificates permission (role or per-user override)
     * plus either full course management or assignment as instructor.
     */
    public function manageCertificates(User $user, Course $course): bool
    {
        if (! $user->hasPermission(Permission::ManageCertificates)) {
            return false;
        }

        return $user->hasPermission(Permission::ManageCourses)
            || $this->isAssignedInstructor($user, $course);
    }

    protected function isAssignedInstructor(User $user, Course $course): bool
    {
        return $user->hasPermission(Permission::ManageOwnCourses)
            && $course->isTaughtBy($user);
    }
}
