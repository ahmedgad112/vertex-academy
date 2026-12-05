<?php

namespace Tests\Feature;

use App\Actions\Courses\EnrollStudentInCourse;
use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CourseLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_courses_are_running_by_default(): void
    {
        $course = Course::query()->create([
            'instructor_id' => User::factory()->instructor()->create()->id,
            'title' => 'Default Status Course',
            'type' => 'free',
        ])->fresh();

        $this->assertSame(CourseStatus::Published, $course->status);
    }

    public function test_command_ends_courses_whose_end_date_has_passed(): void
    {
        $expired = Course::factory()->create(['ends_at' => today()->subDay()]);
        $endsToday = Course::factory()->create(['ends_at' => today()]);
        $withoutEndDate = Course::factory()->create(['ends_at' => null]);
        $draft = Course::factory()->draft()->create(['ends_at' => today()->subDay()]);

        $this->artisan('courses:close-ended')->assertSuccessful();

        $this->assertSame(CourseStatus::Ended, $expired->fresh()->status);
        $this->assertSame(CourseStatus::Published, $endsToday->fresh()->status);
        $this->assertSame(CourseStatus::Published, $withoutEndDate->fresh()->status);
        $this->assertSame(CourseStatus::Draft, $draft->fresh()->status);
    }

    public function test_enrollment_is_blocked_when_course_is_full(): void
    {
        $course = Course::factory()->free()->create(['capacity' => 1]);
        $first = User::factory()->create();
        $second = User::factory()->create();

        $action = app(EnrollStudentInCourse::class);
        $action->handle($first, $course);

        $this->expectException(ValidationException::class);

        $action->handle($second, $course);
    }

    public function test_enrolled_student_is_not_blocked_by_a_full_course(): void
    {
        $course = Course::factory()->free()->create(['capacity' => 1]);
        $student = User::factory()->create();

        $action = app(EnrollStudentInCourse::class);
        $action->handle($student, $course);

        $this->assertTrue($action->handle($student, $course)->isUnlocked());
    }
}
