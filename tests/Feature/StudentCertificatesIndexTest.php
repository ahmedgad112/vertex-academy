<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCertificatesIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_certificates_index_lists_all_published_certificates_across_courses(): void
    {
        $student = User::factory()->student()->create();
        $first = Course::factory()->create(['title' => 'ISO Program']);
        $second = Course::factory()->create(['title' => 'Leadership Lab']);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $first->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $second->id]);

        $ownFirst = Certificate::factory()->published()->create([
            'user_id' => $student->id,
            'course_id' => $first->id,
            'serial' => 'VIA-1001',
        ]);
        Certificate::factory()->published()->create([
            'user_id' => $student->id,
            'course_id' => $second->id,
            'serial' => 'VIA-1002',
        ]);
        Certificate::factory()->create([
            'user_id' => $student->id,
            'course_id' => $first->id,
            'published_at' => null,
            'serial' => 'VIA-DRAFT',
        ]);

        $other = User::factory()->student()->create();
        Enrollment::factory()->create(['user_id' => $other->id, 'course_id' => $first->id]);
        Certificate::factory()->published()->create([
            'user_id' => $other->id,
            'course_id' => $first->id,
            'serial' => 'VIA-OTHER',
        ]);

        $this->actingAs($student)
            ->get(route('student.certificates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Certificate/Index')
                ->has('certificates', 2)
                ->where('certificates.0.serial', 'VIA-1002')
                ->where('certificates.1.serial', $ownFirst->serial)
                ->where('certificates.1.view_url', route('student.courses.certificate', $first))
                ->where('certificates.1.pdf_url', route('student.courses.certificate.pdf', $first))
                ->missing('certificates.0.email'));
    }

    public function test_empty_certificates_index_is_reachable_for_students(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.certificates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Certificate/Index')
                ->has('certificates', 0));
    }

    public function test_guests_and_instructors_cannot_open_the_student_certificates_index(): void
    {
        $this->get(route('student.certificates.index'))->assertRedirect();

        $instructor = User::factory()->instructor()->create();

        $this->actingAs($instructor)
            ->get(route('student.certificates.index'))
            ->assertForbidden();
    }
}
