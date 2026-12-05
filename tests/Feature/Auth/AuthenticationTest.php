<?php

namespace Tests\Feature\Auth;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_chooser_can_be_rendered(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/PortalChooser'));
    }

    public function test_each_portal_has_its_own_login_screen(): void
    {
        foreach (['student', 'instructor', 'admin'] as $portal) {
            $this->get(route("{$portal}.login"))
                ->assertOk()
                ->assertInertia(fn ($page) => $page
                    ->component('Auth/Login')
                    ->where('portal', $portal));
        }
    }

    public function test_only_the_student_login_offers_registration(): void
    {
        $this->get(route('student.login'))
            ->assertInertia(fn ($page) => $page->where('canRegister', true));

        $this->get(route('instructor.login'))
            ->assertInertia(fn ($page) => $page->where('canRegister', false));
    }

    public function test_students_can_login_with_email(): void
    {
        $user = User::factory()->student()->create();

        $response = $this->post(route('student.login'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('student.dashboard', absolute: false));
    }

    public function test_students_can_login_with_id_or_passport_number(): void
    {
        $user = User::factory()->student()->create();
        StudentProfile::query()->create(['user_id' => $user->id, 'id_passport' => 'A1234567']);

        $response = $this->post(route('student.login'), [
            'login' => ' a1234567 ',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('student.dashboard', absolute: false));
    }

    public function test_instructors_login_with_email_only(): void
    {
        $user = User::factory()->instructor()->create();

        $this->post(route('instructor.login'), [
            'login' => 'A1234567',
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();

        $response = $this->post(route('instructor.login'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('instructor.dashboard', absolute: false));
    }

    public function test_admins_login_from_the_admin_portal(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->post(route('admin.login'), [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_a_student_cannot_sign_in_through_the_instructor_portal(): void
    {
        $user = User::factory()->student()->create();

        $this->post(route('instructor.login'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_an_instructor_cannot_sign_in_through_the_student_portal(): void
    {
        $user = User::factory()->instructor()->create();

        $this->post(route('student.login'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->student()->create();

        $this->post(route('student.login'), [
            'login' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_inactive_users_cannot_login(): void
    {
        $user = User::factory()->student()->inactive()->create();

        $this->post(route('student.login'), [
            'login' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_login_of_the_portal_they_tried_to_open(): void
    {
        $this->get(route('student.dashboard'))->assertRedirect(route('student.login'));
        $this->get(route('instructor.dashboard'))->assertRedirect(route('instructor.login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_users_skip_the_login_screens(): void
    {
        $user = User::factory()->instructor()->create();

        $this->actingAs($user)
            ->get(route('student.login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
