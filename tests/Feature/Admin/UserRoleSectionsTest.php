<?php

namespace Tests\Feature\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_page_lists_all_accounts_including_enrolled_students(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->instructor()->create(['name' => 'Only Staff']);
        $applicant = User::factory()->student()->create(['name' => 'Applicant Student']);
        $course = Course::factory()->create(['instructor_id' => $admin->id]);

        Enrollment::factory()->create([
            'user_id' => $applicant->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.index'));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Users/Index')
                ->has('users.data', 3)
                ->where('users.data.0.name', $admin->name));
    }

    public function test_users_page_student_filter_includes_course_applicants_with_user_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create([
            'title' => 'Comprehensive Accreditation Program - ISO 15189',
            'instructor_id' => $admin->id,
        ]);
        $batch = Batch::factory()->create([
            'course_id' => $course->id,
            'name' => 'Batch 1',
            'number' => 1,
        ]);

        $applicants = User::factory()->student()->count(40)->create();

        foreach ($applicants as $index => $applicant) {
            $applicant->studentProfile()->updateOrCreate(
                ['user_id' => $applicant->id],
                [
                    'batch_id' => $batch->id,
                    'phone' => '+20100000'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                ],
            );

            Enrollment::factory()->create([
                'user_id' => $applicant->id,
                'course_id' => $course->id,
                'status' => EnrollmentStatus::Active,
            ]);
        }

        User::factory()->student()->create(['name' => 'No Application Student']);

        $response = $this->actingAs($admin)->get(route('admin.users.index', ['role' => UserRole::Student->value]));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Users/Index')
                ->has('users.data', 41)
                ->where('filters.role', UserRole::Student->value)
                ->where('users.data.0.applications_count', 1));

        $this->assertSame(
            40,
            User::query()->where('role', UserRole::Student)->whereHas('enrollments')->count(),
        );
        $this->assertSame(
            41,
            User::query()->where('role', UserRole::Student)->count(),
        );
    }

    public function test_applicants_page_lists_courses_with_applications(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'Histology', 'instructor_id' => $admin->id]);
        Course::factory()->create(['title' => 'Empty Course', 'instructor_id' => $admin->id]);
        $batch = Batch::factory()->create(['course_id' => $course->id, 'name' => 'Batch 1', 'number' => 1]);
        $applicant = User::factory()->student()->create(['name' => 'Applicant Student']);
        User::factory()->student()->create(['name' => 'No Application']);

        $applicant->studentProfile()->create([
            'batch_id' => $batch->id,
            'phone' => '+201000000000',
        ]);

        Enrollment::factory()->create([
            'user_id' => $applicant->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.applicants'));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Users/Applicants')
                ->where('courses.data.0.title', 'Histology')
                ->where('courses.data.0.applicants_count', 1)
                ->where('courses.data.0.active_count', 1)
                ->where('courses.data.0.batches.0.name', 'Batch 1')
                ->missing('courses.data.1'));
    }

    public function test_course_applicants_page_lists_all_applicants_for_the_selected_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'Histology', 'instructor_id' => $admin->id]);
        $otherCourse = Course::factory()->create(['title' => 'Pathology', 'instructor_id' => $admin->id]);
        $batch = Batch::factory()->create(['course_id' => $course->id, 'name' => 'Batch 1', 'number' => 1]);
        $otherBatch = Batch::factory()->create(['course_id' => $course->id, 'name' => 'Batch 2', 'number' => 2]);

        $applicants = User::factory()->student()->count(16)->create();
        foreach ($applicants as $index => $applicant) {
            $applicant->studentProfile()->create([
                'batch_id' => $index < 10 ? $batch->id : $otherBatch->id,
                'phone' => '+2010000000'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            ]);
            Enrollment::factory()->create([
                'user_id' => $applicant->id,
                'course_id' => $course->id,
                'status' => EnrollmentStatus::Active,
            ]);
        }

        $otherApplicant = User::factory()->student()->create(['name' => 'Other Course Student']);
        Enrollment::factory()->create([
            'user_id' => $otherApplicant->id,
            'course_id' => $otherCourse->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.applicants.course', $course));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Users/CourseApplicants')
                ->where('course.title', 'Histology')
                ->where('applicants.total', 16)
                ->has('applicants.data', 16)
                ->where('applicants.data.0.application_status', 'active')
                ->where('applicants.data.0.application_status_label', 'Active')
                ->has('batches', 2));

        $this->actingAs($admin)
            ->get(route('admin.users.applicants.course', ['course' => $course, 'batch' => $batch->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('applicants.total', 10)
                ->has('applicants.data', 10)
                ->where('filters.batch', $batch->id));
    }

    public function test_admin_can_create_a_custom_role_and_toggle_permissions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.roles.store'), [
                'name' => 'Content Reviewer',
                'base_role' => UserRole::Instructor->value,
            ])
            ->assertRedirect();

        $role = Role::query()->where('name', 'Content Reviewer')->firstOrFail();

        $this->assertContains(Permission::ManageOwnCourses->value, $role->permissionValues());

        $this->actingAs($admin)
            ->patch(route('admin.users.roles.permissions.update', $role), [
                'permissions' => [
                    Permission::AccessInstructorPortal->value,
                    Permission::ViewAssignedPrograms->value,
                ],
            ])
            ->assertRedirect();

        $role->refresh();

        $this->assertSame(
            [
                Permission::AccessInstructorPortal->value,
                Permission::ViewAssignedPrograms->value,
            ],
            $role->permissionValues(),
        );
    }

    public function test_custom_role_permissions_are_used_by_the_user_permission_check(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.roles.store'), [
                'name' => 'Student Assistant',
                'base_role' => UserRole::Student->value,
            ]);

        $role = Role::query()->where('name', 'Student Assistant')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.users.roles.permissions.update', $role), [
            'permissions' => [
                Permission::AccessStudentPortal->value,
                Permission::AccessLibrary->value,
            ],
        ]);

        $assistant = User::factory()->create(['role' => $role->key]);

        $this->assertTrue($assistant->hasPermission(Permission::AccessLibrary));
        $this->assertFalse($assistant->hasPermission(Permission::EnrollInPrograms));
        $this->assertTrue($assistant->isStudent());
    }
}
