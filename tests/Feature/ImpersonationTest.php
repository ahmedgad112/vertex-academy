<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Impersonation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_impersonate_a_student_and_return(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Target Student']);

        $this->actingAs($admin)
            ->post(route('admin.users.impersonate', $student))
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($student);
        $this->assertTrue(session()->has(Impersonation::SESSION_KEY));
        $this->assertSame($admin->id, session(Impersonation::SESSION_KEY));

        $this->actingAs($student)
            ->withSession([Impersonation::SESSION_KEY => $admin->id])
            ->post(route('impersonation.leave'))
            ->assertRedirect(route('admin.users.index'));

        $this->assertAuthenticatedAs($admin);
        $this->assertFalse(session()->has(Impersonation::SESSION_KEY));
    }

    public function test_non_admin_cannot_impersonate(): void
    {
        $instructor = User::factory()->instructor()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($instructor)
            ->post(route('admin.users.impersonate', $student))
            ->assertRedirect(route('instructor.dashboard'));

        $this->assertAuthenticatedAs($instructor);
        $this->assertFalse(session()->has(Impersonation::SESSION_KEY));
    }

    public function test_admin_cannot_impersonate_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.impersonate', $admin))
            ->assertForbidden();
    }

    public function test_users_page_exposes_impersonate_capability_for_admins(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('can.impersonate', true));
    }
}
