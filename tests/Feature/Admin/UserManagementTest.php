<?php

namespace Tests\Feature\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_instructor(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Instructor',
            'email' => 'new.instructor@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::Instructor->value,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'new.instructor@example.com',
            'role' => UserRole::Instructor->value,
            'is_active' => true,
        ]);
    }

    public function test_the_password_an_admin_sets_is_saved_for_the_login_email(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Saved Instructor',
            'email' => 'saved.instructor@example.com',
            'password' => 'Instr-Pass-123',
            'password_confirmation' => 'Instr-Pass-123',
            'role' => UserRole::Instructor->value,
            'is_active' => true,
        ])->assertRedirect(route('admin.users.index'));

        $this->actingAs($admin)->post(route('admin.learners.store'), [
            'name' => 'Saved Learner',
            'email' => 'saved.learner@example.com',
            'password' => 'Learner-Pass-123',
            'password_confirmation' => 'Learner-Pass-123',
            'is_active' => true,
            'id_passport' => 'S1234567',
            'affiliation' => 'Cairo University',
        ])->assertRedirect(route('admin.learners.index'));

        $this->assertSame('Instr-Pass-123', User::query()->where('email', 'saved.instructor@example.com')->firstOrFail()->admin_password);
        $this->assertSame('Learner-Pass-123', User::query()->where('email', 'saved.learner@example.com')->firstOrFail()->admin_password);

        $learner = User::query()->where('email', 'saved.learner@example.com')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.learners.update', $learner), [
            'name' => 'Saved Learner',
            'email' => 'saved.learner@example.com',
            'password' => 'Changed-Pass-456',
            'password_confirmation' => 'Changed-Pass-456',
            'is_active' => true,
            'academic_id' => $learner->studentProfile->academic_id,
            'id_passport' => 'S1234567',
            'affiliation' => 'Cairo University',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Changed-Pass-456', $learner->fresh()->admin_password);
    }

    public function test_the_password_an_admin_types_for_a_user_really_signs_them_in(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Login Check',
            'email' => 'login.check@example.com',
            'password' => 'Typed-Pass-789',
            'password_confirmation' => 'Typed-Pass-789',
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ])->assertRedirect(route('admin.users.index'));

        auth()->logout();

        $this->post('/admin/login', ['login' => 'login.check@example.com', 'password' => 'Typed-Pass-789'])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_admin_can_update_user_role_and_status(): void
    {
        $admin = User::factory()->admin()->create();
        $instructor = User::factory()->instructor()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.update', $instructor), [
            'name' => $instructor->name,
            'email' => $instructor->email,
            'role' => UserRole::Instructor->value,
            'is_active' => false,
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $instructor->id,
            'role' => UserRole::Instructor->value,
            'is_active' => false,
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->student()->inactive()->create();

        $response = $this->post(route('student.login'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    public function test_student_cannot_manage_users(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.users.index'))
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_users_page_lists_only_staff_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->instructor()->create(['name' => 'Staff Instructor']);
        User::factory()->student()->create(['name' => 'Hidden Learner']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Users/Index')
                ->has('users.data', 2)
                ->where('roles', function ($roles) {
                    $values = collect($roles)->pluck('value')->all();

                    return in_array(UserRole::Admin->value, $values, true)
                        && in_array(UserRole::Instructor->value, $values, true)
                        && ! in_array(UserRole::Learner->value, $values, true);
                }));
    }

    public function test_admin_has_expected_permissions(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->hasPermission(Permission::ViewUsers));
        $this->assertTrue($admin->hasPermission(Permission::CreateUsers));
        $this->assertTrue($admin->can(Permission::DeleteUsers->value));
    }

    public function test_cannot_delete_last_active_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertForbidden();
    }
}
