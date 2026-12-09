<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\JobTitle;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_profile_page_shows_the_student_details(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'id_passport' => 'A1234567',
            'phone' => '+201000000000',
            'affiliation' => 'Demo Lab',
            'country' => 'Egypt',
        ]);

        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Profile/Edit')
                ->where('student.id_passport', 'A1234567')
                ->where('student.country', 'Egypt')
                ->where('stats.library', 0)
                ->has('certificates', 0));
    }

    public function test_student_profile_lists_only_published_certificates(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::query()->create(['user_id' => $student->id, 'country' => 'Egypt']);
        $course = Course::factory()->create(['title' => 'ISO Program']);

        Certificate::factory()->published()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
        Certificate::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'published_at' => null,
        ]);

        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Profile/Edit')
                ->has('certificates', 1)
                ->where('certificates.0.course', 'ISO Program')
                ->where('certificates.0.view_url', route('student.courses.certificate', $course)));
    }

    public function test_student_can_update_their_profile_but_not_their_id(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::query()->create(['user_id' => $student->id, 'id_passport' => 'A1234567']);

        $this->actingAs($student)
            ->patch(route('student.profile.update'), [
                'name' => 'New Name',
                'email' => 'new@example.com',
                'phone' => '+201111111111',
                'affiliation' => 'New Hospital',
                'country' => 'Egypt',
                'certificates_note' => 'BSc',
                'nationality' => 'Egypt',
                'job_title_id' => JobTitle::factory()->create()->id,
                'id_passport' => 'HACKED',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('student.profile.edit'));

        $this->assertSame('New Name', $student->fresh()->name);
        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $student->id,
            'id_passport' => 'A1234567',
            'affiliation' => 'New Hospital',
            'phone' => '+201111111111',
        ]);
    }

    public function test_student_profile_requires_a_valid_country(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->patch(route('student.profile.update'), [
                'name' => 'New Name',
                'email' => $student->email,
                'phone' => '+201111111111',
                'affiliation' => 'Lab',
                'country' => 'Atlantis',
            ])
            ->assertSessionHasErrors('country');
    }

    public function test_instructor_cannot_open_the_student_profile(): void
    {
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($instructor)
            ->get(route('student.profile.edit'))
            ->assertRedirect(route('instructor.dashboard'));
    }

    public function test_instructor_can_update_their_profile(): void
    {
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($instructor)
            ->get(route('instructor.profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Instructor/Profile/Edit'));

        $this->actingAs($instructor)
            ->patch(route('instructor.profile.update'), [
                'name' => 'Dr. Updated',
                'email' => $instructor->email,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('instructor.profile.edit'));

        $this->assertSame('Dr. Updated', $instructor->fresh()->name);
    }

    public function test_student_library_lists_free_and_purchased_courses(): void
    {
        $student = User::factory()->student()->create();
        $free = Course::factory()->free()->create();
        $paid = Course::factory()->paid()->create();

        $this->actingAs($student)->post(route('student.courses.enroll', $free));
        $this->actingAs($student)->post(route('student.courses.enroll', $paid));
        $this->actingAs($student)->post(route('student.courses.pay', $paid), [
            'card_number' => '4111111111111111',
            'cardholder_name' => 'Test Student',
            'expiry' => '12/30',
            'cvv' => '123',
        ]);

        $this->actingAs($student)
            ->get(route('student.library'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Library/Index')
                ->has('library', 2)
                ->has('pending', 0));
    }

    public function test_student_registration_rejects_a_duplicate_id_number(): void
    {
        $existing = User::factory()->student()->create();
        StudentProfile::query()->create(['user_id' => $existing->id, 'id_passport' => 'P998877']);

        $this->post('/register', [
            'name' => 'Another Student',
            'email' => 'another@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'id_passport' => 'p998877',
            'phone' => '+201111111111',
            'affiliation' => 'Demo Lab',
            'country' => 'Egypt',
        ])->assertSessionHasErrors('id_passport');
    }
}
