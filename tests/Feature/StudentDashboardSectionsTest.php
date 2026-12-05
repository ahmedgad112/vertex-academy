<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_continue_learning_excludes_finished_courses_and_featured_excludes_enrolled_courses(): void
    {
        $student = User::factory()->student()->create();

        $inProgress = Course::factory()->create(['title' => 'In Progress Course']);
        $finished = Course::factory()->create(['title' => 'Finished Course']);
        $enrolledOnly = Course::factory()->create(['title' => 'Already Enrolled Featured']);
        $freshFeatured = Course::factory()->create(['title' => 'Fresh Featured Course']);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $inProgress->id,
            'status' => EnrollmentStatus::Active,
            'unlocked_at' => now()->subDay(),
            'progress_percent' => 40,
        ]);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $finished->id,
            'status' => EnrollmentStatus::Completed,
            'unlocked_at' => now()->subDays(2),
            'progress_percent' => 100,
        ]);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $enrolledOnly->id,
            'status' => EnrollmentStatus::PendingPayment,
            'progress_percent' => 0,
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Dashboard')
                ->has('recent', 1)
                ->where('recent.0.title', 'In Progress Course')
                ->has('finished', 1)
                ->where('finished.0.title', 'Finished Course')
                ->has('featured', 1)
                ->where('featured.0.title', 'Fresh Featured Course'));
    }
}
