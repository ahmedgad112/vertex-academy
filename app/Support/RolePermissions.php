<?php

namespace App\Support;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Role;

class RolePermissions
{
    /**
     * @return list<Permission>
     */
    public static function defaultsFor(UserRole $role): array
    {
        return match ($role) {
            UserRole::Admin => [
                Permission::AccessAdminPortal,
                Permission::ViewUsers,
                Permission::CreateUsers,
                Permission::UpdateUsers,
                Permission::DeleteUsers,
                Permission::ManagePrograms,
                Permission::ManageCourses,
                Permission::ManageEnrollments,
                Permission::ManageNews,
                Permission::ManageSchools,
                Permission::ManageSiteContent,
                Permission::ManageCertificates,
                Permission::ViewReports,
                Permission::ManageBatches,
                Permission::ViewFinances,
                Permission::ManagePayments,
                Permission::ViewLearners,
                Permission::ViewApplicants,
                Permission::ManageInstructorRequests,
                Permission::ManageJobTitles,
                Permission::ManageRoles,
                Permission::ImpersonateUsers,
                Permission::SendEmails,
                Permission::ManageMessages,
                Permission::ViewActivityLog,
                Permission::ViewMailLog,
                Permission::UpdateOwnProfile,
            ],
            UserRole::Instructor => [
                Permission::AccessInstructorPortal,
                Permission::ViewAssignedPrograms,
                Permission::ManageOwnCourses,
                Permission::ManageOwnSessions,
                Permission::ViewAssignedStudents,
                Permission::UpdateOwnProfile,
            ],
            UserRole::Learner => [
                Permission::AccessStudentPortal,
                Permission::ViewOwnEnrollments,
                Permission::EnrollInPrograms,
                Permission::AccessLibrary,
                Permission::UpdateOwnProfile,
            ],
        };
    }

    /**
     * @return list<string>
     */
    public static function defaultValuesFor(UserRole|string $role): array
    {
        $role = $role instanceof UserRole ? $role : (UserRole::tryFrom($role) ?? UserRole::Learner);

        return array_map(
            fn (Permission $permission) => $permission->value,
            self::defaultsFor($role),
        );
    }

    /**
     * @return list<string>
     */
    public static function valuesForRoleKey(string $roleKey): array
    {
        $role = Role::query()->where('key', $roleKey)->first();

        if ($role) {
            return $role->permissionValues();
        }

        return self::defaultValuesFor($roleKey);
    }

    public static function roleHas(UserRole|string $role, Permission $permission): bool
    {
        $roleKey = $role instanceof UserRole ? $role->value : $role;

        return in_array($permission->value, self::valuesForRoleKey($roleKey), true);
    }

    /**
     * @return array<string, list<array{value: string, label: string, group: string}>>
     */
    public static function matrix(): array
    {
        $matrix = [];

        foreach (Role::query()->orderByDesc('is_system')->orderBy('name')->get() as $role) {
            $matrix[$role->key] = array_map(
                fn (Permission $permission) => [
                    'value' => $permission->value,
                    'label' => $permission->label(),
                    'group' => $permission->group(),
                ],
                array_map(fn (string $permission) => Permission::from($permission), $role->permissionValues()),
            );
        }

        return $matrix;
    }

    /**
     * @return list<array{value: string, label: string, group: string}>
     */
    public static function allPermissions(): array
    {
        return array_map(
            fn (Permission $permission) => [
                'value' => $permission->value,
                'label' => $permission->label(),
                'group' => $permission->group(),
            ],
            Permission::cases(),
        );
    }
}
