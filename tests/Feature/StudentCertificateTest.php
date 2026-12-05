<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCertificateTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledStudent(Course $course): User
    {
        $student = User::factory()->student()->create();

        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $student;
    }

    public function test_student_sees_a_show_certificate_link_on_the_course_page_once_issued(): void
    {
        $course = Course::factory()->create();
        $student = $this->enrolledStudent($course);

        $this->actingAs($student)
            ->get(route('student.courses.learn', $course))
            ->assertInertia(fn ($page) => $page->where('certificateUrl', null));

        Certificate::factory()->published()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($student)
            ->get(route('student.courses.learn', $course))
            ->assertInertia(fn ($page) => $page->where('certificateUrl', route('student.courses.certificate', $course)));
    }

    public function test_student_views_only_his_own_certificate(): void
    {
        $course = Course::factory()->create();
        $student = $this->enrolledStudent($course);
        $other = $this->enrolledStudent($course);

        $own = Certificate::factory()->published()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        Certificate::factory()->published()->create(['user_id' => $other->id, 'course_id' => $course->id]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Certificate/Show')
                ->where('certificate.name', $student->name)
                ->where('certificate.serial', $own->serial)
                ->missing('certificate.email'));
    }

    public function test_student_without_a_certificate_gets_not_found(): void
    {
        $course = Course::factory()->create();
        $student = $this->enrolledStudent($course);
        Certificate::factory()->published()->create(['course_id' => $course->id]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertNotFound();

        $this->actingAs($student)
            ->get(route('student.courses.certificate.pdf', $course))
            ->assertNotFound();
    }

    public function test_pdf_view_contains_only_the_students_own_certificate(): void
    {
        $course = Course::factory()->create();
        $student = $this->enrolledStudent($course);
        $other = $this->enrolledStudent($course);

        $own = Certificate::factory()->published()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        Certificate::factory()->published()->create(['user_id' => $other->id, 'course_id' => $course->id]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate.pdf', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Certificate/Print')
                ->has('certificates', 1)
                ->where('certificates.0.serial', $own->serial));
    }

    public function test_certificate_stays_reachable_after_the_course_has_ended(): void
    {
        $course = Course::factory()->create(['status' => CourseStatus::Ended]);
        $student = $this->enrolledStudent($course);
        Certificate::factory()->published()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($student)->get(route('student.courses.learn', $course))->assertOk();
        $this->actingAs($student)->get(route('student.courses.certificate', $course))->assertOk();
    }

    public function test_guests_cannot_open_certificates(): void
    {
        $course = Course::factory()->create();

        $this->get(route('student.courses.certificate', $course))->assertRedirect();
    }
}
