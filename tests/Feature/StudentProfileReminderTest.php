<?php

namespace Tests\Feature;

use App\Models\StudentProfile;
use App\Models\User;
use App\Support\StudentProfileReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentProfileReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_incomplete_students_receive_a_soft_profile_reminder_without_being_blocked(): void
    {
        $student = User::factory()->student()->create(['photo_path' => null]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Dashboard')
                ->where('profileReminder.show', true)
                ->where('profileReminder.missing', ['photo', 'affiliation', 'id_passport'])
                ->where('profileReminder.profile_url', route('student.profile.edit')));
    }

    public function test_complete_students_do_not_receive_the_profile_reminder(): void
    {
        $student = User::factory()->student()->create(['photo_path' => 'profiles/alice.jpg']);
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'id_passport' => 'A1234567',
            'affiliation' => 'Demo Lab',
            'country' => 'Egypt',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('profileReminder', null));
    }

    public function test_admins_and_instructors_are_not_shown_the_student_profile_reminder(): void
    {
        $admin = User::factory()->admin()->create(['photo_path' => null]);
        $instructor = User::factory()->instructor()->create(['photo_path' => null]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('profileReminder', null));

        $this->actingAs($instructor)
            ->get(route('instructor.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('profileReminder', null));
    }

    public function test_students_can_dismiss_the_reminder_for_the_current_session(): void
    {
        $student = User::factory()->student()->create(['photo_path' => null]);

        $this->actingAs($student)
            ->delete(route('student.profile.reminder.dismiss'))
            ->assertRedirect();

        $this->assertTrue(session(StudentProfileReminder::SESSION_DISMISSED));

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('profileReminder', null));
    }

    public function test_the_reminder_returns_after_a_later_login_until_the_profile_is_complete(): void
    {
        $student = User::factory()->student()->create(['photo_path' => null]);

        $this->post(route('student.login'), [
            'login' => $student->email,
            'password' => 'password',
        ])->assertRedirect(route('student.dashboard', absolute: false));

        $this->delete(route('student.profile.reminder.dismiss'))->assertRedirect();

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertInertia(fn ($page) => $page->where('profileReminder', null));

        $this->post('/logout')->assertRedirect('/');

        $this->post(route('student.login'), [
            'login' => $student->email,
            'password' => 'password',
        ])->assertRedirect(route('student.dashboard', absolute: false));

        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('profileReminder.show', true)
                ->where('profileReminder.missing', ['photo', 'affiliation', 'id_passport']));
    }

    public function test_missing_fields_only_include_what_is_still_empty(): void
    {
        $student = User::factory()->student()->create(['photo_path' => 'profiles/alice.jpg']);
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'id_passport' => 'A1234567',
            'affiliation' => null,
            'country' => 'Egypt',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('profileReminder.show', true)
                ->where('profileReminder.missing', ['affiliation']));
    }
}
