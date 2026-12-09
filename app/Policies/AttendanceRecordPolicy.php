<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\User;

class AttendanceRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->hasPermission(Permission::ManageCourses) || $user->hasPermission(Permission::ManageBatches))
            || $user->hasPermission(Permission::ManageOwnSessions)
            || $user->hasPermission(Permission::ViewAssignedStudents)
            || $user->hasPermission(Permission::ViewOwnEnrollments);
    }

    public function viewBatch(User $user, Batch $batch): bool
    {
        if (($user->hasPermission(Permission::ManageCourses) || $user->hasPermission(Permission::ManageBatches))) {
            return true;
        }

        if ($user->hasPermission(Permission::ManageOwnSessions) || $user->hasPermission(Permission::ViewAssignedStudents)) {
            return $batch->isTaughtBy($user);
        }

        return false;
    }

    public function mark(User $user, Batch $batch): bool
    {
        if (($user->hasPermission(Permission::ManageCourses) || $user->hasPermission(Permission::ManageBatches))) {
            return true;
        }

        return $user->hasPermission(Permission::ManageOwnSessions)
            && $batch->isTaughtBy($user);
    }

    public function viewOwn(User $user, AttendanceRecord $record): bool
    {
        return $user->hasPermission(Permission::ViewOwnEnrollments)
            && $record->user_id === $user->id;
    }
}
