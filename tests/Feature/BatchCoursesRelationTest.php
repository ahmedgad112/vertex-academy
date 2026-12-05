<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchCoursesRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_batch_with_multiple_courses(): void
    {
        $admin = User::factory()->admin()->create();
        $courseA = Course::factory()->create(['title' => 'Course A']);
        $courseB = Course::factory()->create(['title' => 'Course B']);

        $this->actingAs($admin)
            ->post(route('admin.batches.store'), [
                'name' => 'Mixed Batch',
                'course_ids' => [$courseA->id, $courseB->id],
            ])
            ->assertRedirect(route('admin.batches.index'));

        $batch = Batch::query()->where('name', 'Mixed Batch')->first();

        $this->assertNotNull($batch);
        $this->assertEqualsCanonicalizing(
            [$courseA->id, $courseB->id],
            $batch->courses()->pluck('courses.id')->all(),
        );
    }

    public function test_admin_can_edit_batch_on_dedicated_page(): void
    {
        $admin = User::factory()->admin()->create();
        $courseA = Course::factory()->create();
        $courseB = Course::factory()->create();
        $courseC = Course::factory()->create();
        $batch = Batch::factory()->withCourses([$courseA, $courseB])->create(['name' => 'Editable']);

        $this->actingAs($admin)
            ->get(route('admin.batches.edit', $batch))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Batches/Form')
                ->where('batch.id', $batch->id)
                ->has('batch.course_ids', 2));

        $this->actingAs($admin)
            ->put(route('admin.batches.update', $batch), [
                'name' => 'Editable Updated',
                'course_ids' => [$courseB->id, $courseC->id],
            ])
            ->assertRedirect(route('admin.batches.index'));

        $batch->refresh();

        $this->assertSame('Editable Updated', $batch->name);
        $this->assertEqualsCanonicalizing(
            [$courseB->id, $courseC->id],
            $batch->courses()->pluck('courses.id')->all(),
        );
    }

    public function test_admin_delete_confirmation_page_and_destroy(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::factory()->withCourses($course)->create(['name' => 'Doomed']);

        $this->actingAs($admin)
            ->get(route('admin.batches.delete', $batch))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Batches/Delete')
                ->where('batch.name', 'Doomed'));

        $this->actingAs($admin)
            ->delete(route('admin.batches.destroy', $batch))
            ->assertRedirect(route('admin.batches.index'));

        $this->assertDatabaseMissing('batches', ['id' => $batch->id]);
        $this->assertDatabaseMissing('batch_course', ['batch_id' => $batch->id]);
    }

    public function test_create_batch_requires_at_least_one_course(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.batches.create'))
            ->post(route('admin.batches.store'), [
                'name' => 'Empty',
                'course_ids' => [],
            ])
            ->assertRedirect(route('admin.batches.create'))
            ->assertSessionHasErrors('course_ids');
    }

    public function test_batch_show_lists_courses_before_attendance(): void
    {
        $admin = User::factory()->admin()->create();
        $courseA = Course::factory()->create(['title' => 'Course Alpha']);
        $courseB = Course::factory()->create(['title' => 'Course Beta']);
        $batch = Batch::factory()->withCourses([$courseA, $courseB])->create(['name' => 'Openable']);

        $this->actingAs($admin)
            ->get(route('admin.batches.show', $batch))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Batches/Show')
                ->where('batch.name', 'Openable')
                ->has('courses', 2)
                ->where('courses.0.title', 'Course Alpha'));
    }
}
