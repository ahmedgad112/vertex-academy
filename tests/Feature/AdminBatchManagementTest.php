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
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $this->actingAs($admin)
            ->get(route('admin.batches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Batches/Index')
                ->where('batches.0.course', 'ISO 15189 Program')
                ->where('batches.0.number', 1)
                ->has('courses', 1));
    }

    public function test_admin_creates_a_batch_linked_to_chosen_courses(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.batches.store'), ['course_ids' => [$course->id]])
            ->assertRedirect(route('admin.batches.index'));

        $batch = Batch::query()->whereHas('courses', fn ($query) => $query->where('courses.id', $course->id))->latest('id')->first();

        $this->assertNotNull($batch);
        $this->assertTrue($batch->courses()->where('courses.id', $course->id)->exists());
    }

    public function test_batches_are_numbered_globally(): void
    {
        $admin = User::factory()->admin()->create();
        $first = Course::factory()->create();
        $second = Course::factory()->create();
        $before = Batch::query()->count();

        foreach ([$first, $first, $second] as $course) {
            $this->actingAs($admin)->post(route('admin.batches.store'), ['course_ids' => [$course->id]]);
        }

        $this->assertSame($before + 3, Batch::query()->count());
        $this->assertSame([1, 2, 3, 4], Batch::query()->orderBy('number')->pluck('number')->all());
        $this->assertSame(2, $first->batches()->count());
        $this->assertSame(1, $second->batches()->count());
    }

    public function test_a_custom_name_is_kept(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.batches.store'), ['course_ids' => [$course->id], 'name' => 'Spring cohort']);

        $batch = Batch::query()->where('name', 'Spring cohort')->first();

        $this->assertNotNull($batch);
        $this->assertSame(2, $batch->number);
        $this->assertTrue($batch->courses()->where('courses.id', $course->id)->exists());
    }

    public function test_courses_are_required_and_must_exist(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.batches.create'))
            ->post(route('admin.batches.store'), [])
            ->assertRedirect(route('admin.batches.create'))
            ->assertSessionHasErrors('course_ids');

        $this->actingAs($admin)
            ->from(route('admin.batches.create'))
            ->post(route('admin.batches.store'), ['course_ids' => [999999]])
            ->assertRedirect(route('admin.batches.create'))
            ->assertSessionHasErrors('course_ids.0');

        $this->assertSame(1, Batch::query()->count());
    }

    public function test_students_cannot_manage_batches(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();

        $this->actingAs($student)
            ->post(route('admin.batches.store'), ['course_ids' => [$course->id]])
            ->assertRedirect();

        $this->assertSame(1, Batch::query()->count());

        $this->actingAs($student)->get(route('admin.batches.index'))->assertRedirect();
    }
}
