<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBatchManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_the_batches_page_with_every_batch_and_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'ISO 15189 Program']);
        Batch::query()->where('number', 1)->firstOrFail()->update(['course_id' => $course->id]);

        $this->actingAs($admin)
            ->get(route('admin.batches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Batches/Index')
                ->where('batches.0.course', 'ISO 15189 Program')
                ->where('batches.0.number', 1)
                ->has('courses', 1));
    }

    public function test_admin_creates_a_batch_linked_to_the_chosen_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.batches.store'), ['course_id' => $course->id])
            ->assertRedirect(route('admin.batches.index'));

        $this->assertDatabaseHas('batches', [
            'course_id' => $course->id,
            'number' => 1,
            'name' => 'Batch 1',
        ]);
    }

    public function test_batches_are_numbered_per_course(): void
    {
        $admin = User::factory()->admin()->create();
        $first = Course::factory()->create();
        $second = Course::factory()->create();

        foreach ([$first, $first, $second] as $course) {
            $this->actingAs($admin)->post(route('admin.batches.store'), ['course_id' => $course->id]);
        }

        $this->assertSame([1, 2], Batch::query()->where('course_id', $first->id)->orderBy('number')->pluck('number')->all());
        $this->assertSame([1], Batch::query()->where('course_id', $second->id)->pluck('number')->all());
    }

    public function test_a_custom_name_is_kept(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.batches.store'), ['course_id' => $course->id, 'name' => 'Spring cohort']);

        $this->assertDatabaseHas('batches', ['course_id' => $course->id, 'name' => 'Spring cohort', 'number' => 1]);
    }

    public function test_a_course_is_required_and_must_exist(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.batches.store'), [])
            ->assertSessionHasErrors('course_id');

        $this->actingAs($admin)
            ->post(route('admin.batches.store'), ['course_id' => 999999])
            ->assertSessionHasErrors('course_id');

        $this->assertSame(1, Batch::query()->count());
    }

    public function test_students_cannot_manage_batches(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();

        $this->actingAs($student)
            ->post(route('admin.batches.store'), ['course_id' => $course->id])
            ->assertRedirect();

        $this->assertSame(1, Batch::query()->count());

        $this->actingAs($student)->get(route('admin.batches.index'))->assertRedirect();
    }
}
