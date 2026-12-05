<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Enrollment;
use App\Models\LectureMaterial;
use App\Models\User;

class LectureMaterialPolicy
{
    /**
     * Admins and the instructor who owns the week can always open a file.
     * Anyone who can see a published course can open the files of its free
     * preview lectures. Every other file needs an unlocked enrollment (free
     * or paid) in the course.
     */
    public function view(User $user, LectureMaterial $material): bool
    {
        $course = $material->course();

        if ($user->can('manage', $material->lecture->week)) {
            return true;
        }

        if ($material->lecture->is_free_preview && $user->can('view', $course) && $course->status->value === 'published') {
            return true;
        }

        if (! $user->hasPermission(Permission::AccessLibrary)) {
            return false;
        }

        return Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->unlocked()
            ->exists();
    }
}
