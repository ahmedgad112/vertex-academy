<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FreePreviewLectureTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private Course $course;

    private LectureMaterial $introMaterial;

    private LectureMaterial $lockedMaterial;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->instructor = User::factory()->instructor()->create();
        $this->course = Course::factory()->paid()->create(['instructor_id' => $this->instructor->id]);

        $week = CourseWeek::factory()->for($this->course)->ownedBy($this->instructor)->create();

        $intro = Lecture::factory()->for($week, 'week')->freePreview()->create(['title' => 'Course intro']);
        $paidLecture = Lecture::factory()->for($week, 'week')->create(['title' => 'Paid lecture']);

        Storage::disk('local')->put('course-materials/intro.mp4', 'video');
        Storage::disk('local')->put('course-materials/paid.pdf', 'pdf');

        $this->introMaterial = LectureMaterial::factory()->for($intro)->video()->create(['path' => 'course-materials/intro.mp4']);
        $this->lockedMaterial = LectureMaterial::factory()->for($paidLecture)->create(['path' => 'course-materials/paid.pdf']);
    }

    public function test_student_without_access_only_gets_details_and_the_free_preview(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.courses.show', $this->course->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Catalog/Show')
                ->has('previews', 1)
                ->where('previews.0.title', 'Course intro')
                ->has('previews.0.materials', 1))
            ->assertDontSee('Paid lecture');

        $this->actingAs($student)
            ->get(route('student.courses.learn', $this->course->slug))
            ->assertRedirect(route('student.courses.show', $this->course->slug));
    }

    public function test_preview_files_are_open_to_everyone_but_paid_files_are_not(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('materials.show', $this->introMaterial))->assertOk();
        $this->actingAs($student)->get(route('materials.show', $this->lockedMaterial))->assertForbidden();
    }

    public function test_preview_files_of_unpublished_courses_stay_private(): void
    {
        $this->course->update(['status' => 'draft']);

        $student = User::factory()->student()->create();

        $this->actingAs($student)->get(route('materials.show', $this->introMaterial))->assertForbidden();
    }

    public function test_enrolled_student_is_sent_to_the_full_course_instead_of_the_preview(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('student.courses.enroll', $this->course->slug));
        $this->actingAs($student)->post(route('student.courses.pay', $this->course->slug), [
            'card_number' => '4111111111111111',
            'cardholder_name' => 'Test Student',
            'expiry' => '12/30',
            'cvv' => '123',
        ]);

        $this->actingAs($student)
            ->get(route('student.courses.show', $this->course->slug))
            ->assertInertia(fn (Assert $page) => $page->has('previews', 0));

        $this->actingAs($student)
            ->get(route('student.courses.learn', $this->course->slug))
            ->assertOk()
            ->assertSee('Paid lecture');
    }

    public function test_instructor_can_mark_a_lecture_as_free_preview(): void
    {
        $week = CourseWeek::where('course_id', $this->course->id)->firstOrFail();

        $this->actingAs($this->instructor)
            ->post(route('instructor.lectures.store', $week), [
                'title' => 'Another intro',
                'is_free_preview' => true,
            ])
            ->assertRedirect();

        $lecture = Lecture::where('title', 'Another intro')->firstOrFail();
        $this->assertTrue($lecture->is_free_preview);

        $this->actingAs($this->instructor)
            ->patch(route('instructor.lectures.update', $lecture), [
                'title' => 'Another intro',
                'is_free_preview' => false,
            ])
            ->assertRedirect();

        $this->assertFalse($lecture->fresh()->is_free_preview);
    }
}
