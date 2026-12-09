<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprehensiveActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_create_publish_and_graduates_visibility_are_logged(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ops Admin']);

        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'title' => 'Logged Course',
                'type' => 'paid',
                'status' => 'published',
                'price' => 0,
                'currency' => 'EGP',
                'instructor_ids' => [$admin->id],
            ])
            ->assertRedirect(route('admin.courses.index'));

        $course = Course::query()->where('title', 'Logged Course')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::CourseCreated->value,
            'target_label' => 'Logged Course',
        ]);

        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $student = User::factory()->student()->create(['name' => 'Logged Student']);
        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate', $course))
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::CertificatesGenerated->value,
            'target_key' => (string) $course->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.publish', $course), [
                'user_ids' => [$student->id],
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::CertificatesPublished->value,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.graduates', $course), [
                'user_ids' => [$student->id],
                'show_on_graduates' => false,
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::CertificateGraduatesVisibilityUpdated->value,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/ActivityLogs/Index')
                ->has('logs')
                ->where('logs.data.0.action', ActivityAction::CertificateGraduatesVisibilityUpdated->value)
                ->where('logs.data.0.actor', 'Ops Admin'));
    }

    public function test_user_create_is_logged_for_authenticated_admins(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Logged User',
                'email' => 'logged-user@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'instructor',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::UserCreated->value,
            'target_label' => 'New Logged User',
        ]);
    }
}
