<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InstructorContentIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $first;

    private User $second;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->first = User::factory()->instructor()->create();
        $this->second = User::factory()->instructor()->create();

        $this->course = Course::factory()->free()->create(['instructor_id' => $this->first->id]);
        $this->course->instructors()->syncWithoutDetaching([$this->second->id]);
    }

    /**
     * @return array{0: CourseWeek, 1: Lecture, 2: LectureMaterial}
     */
    private function contentOwnedBy(User $instructor): array
    {
        $week = CourseWeek::factory()->for($this->course)->ownedBy($instructor)->create();
        $lecture = Lecture::factory()->for($week, 'week')->create();

        $path = 'course-materials/'.$this->course->id.'/'.$instructor->id.'.pdf';
        Storage::disk('local')->put($path, 'content');

        $material = LectureMaterial::factory()->for($lecture)->create(['path' => $path]);

        return [$week, $lecture, $material];
    }

    public function test_every_assigned_instructor_sees_the_course(): void
    {
        foreach ([$this->first, $this->second] as $instructor) {
            $this->actingAs($instructor)
                ->get(route('instructor.courses.index'))
                ->assertOk()
                ->assertSee($this->course->title);
        }
    }

    public function test_a_co_instructor_sees_other_weeks_only_as_locked_placeholders(): void
    {
        [$firstWeek] = $this->contentOwnedBy($this->first);
        [$secondWeek] = $this->contentOwnedBy($this->second);

        $this->actingAs($this->second)
            ->get(route('instructor.courses.show', $this->course))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Instructor/Courses/Manage')
                ->has('weeks', 2)
                ->where('weeks.0.id', $firstWeek->id)
                ->where('weeks.0.locked', true)
                ->where('weeks.0.owner_name', $this->first->name)
                ->where('weeks.0.lectures', [])
                ->where('weeks.1.id', $secondWeek->id)
                ->where('weeks.1.locked', false)
                ->has('weeks.1.lectures', 1)
                ->has('weeks.1.lectures.0.materials', 1));
    }

    public function test_a_co_instructor_cannot_change_a_week_he_does_not_own(): void
    {
        [$week, $lecture, $material] = $this->contentOwnedBy($this->first);

        $this->actingAs($this->second)
            ->patch(route('instructor.weeks.update', $week), ['title' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($this->second)
            ->delete(route('instructor.weeks.destroy', $week))
            ->assertForbidden();

        $this->actingAs($this->second)
            ->post(route('instructor.lectures.store', $week), ['title' => 'Sneaky lecture'])
            ->assertForbidden();

        $this->actingAs($this->second)
            ->patch(route('instructor.lectures.update', $lecture), ['title' => 'Hijacked'])
            ->assertForbidden();

        $this->actingAs($this->second)
            ->delete(route('instructor.lectures.destroy', $lecture))
            ->assertForbidden();

        $this->actingAs($this->second)
            ->post(route('instructor.materials.store', $lecture), [
                'file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($this->second)
            ->delete(route('instructor.materials.destroy', $material))
            ->assertForbidden();

        $this->assertDatabaseHas('course_weeks', ['id' => $week->id, 'title' => $week->title]);
        $this->assertDatabaseHas('lectures', ['id' => $lecture->id, 'title' => $lecture->title]);
        $this->assertDatabaseHas('lecture_materials', ['id' => $material->id]);
        Storage::disk('local')->assertExists($material->path);
    }

    public function test_a_co_instructor_cannot_open_files_of_another_instructor(): void
    {
        [, , $firstMaterial] = $this->contentOwnedBy($this->first);
        [, , $secondMaterial] = $this->contentOwnedBy($this->second);

        $this->actingAs($this->second)->get(route('materials.show', $firstMaterial))->assertForbidden();
        $this->actingAs($this->second)->get(route('materials.show', $secondMaterial))->assertOk();
        $this->actingAs($this->first)->get(route('materials.show', $firstMaterial))->assertOk();
        $this->actingAs($this->first)->get(route('materials.show', $secondMaterial))->assertForbidden();
    }

    public function test_new_weeks_belong_to_the_instructor_who_created_them(): void
    {
        $this->actingAs($this->second)
            ->post(route('instructor.weeks.store', $this->course), ['title' => 'Second week'])
            ->assertRedirect();

        $this->assertDatabaseHas('course_weeks', [
            'course_id' => $this->course->id,
            'title' => 'Second week',
            'instructor_id' => $this->second->id,
        ]);
    }

    public function test_enrolled_students_see_the_content_of_every_instructor(): void
    {
        [, , $firstMaterial] = $this->contentOwnedBy($this->first);
        [, , $secondMaterial] = $this->contentOwnedBy($this->second);

        $student = User::factory()->student()->create();
        $this->actingAs($student)->post(route('student.courses.enroll', $this->course->slug));

        $this->actingAs($student)
            ->get(route('student.courses.learn', $this->course->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('weeks', 2));

        $this->actingAs($student)->get(route('materials.show', $firstMaterial))->assertOk();
        $this->actingAs($student)->get(route('materials.show', $secondMaterial))->assertOk();
    }

    public function test_removed_instructor_loses_access_to_the_course_and_his_week(): void
    {
        [, , $material] = $this->contentOwnedBy($this->second);

        $this->course->instructors()->detach($this->second->id);

        $this->actingAs($this->second)
            ->get(route('instructor.courses.show', $this->course))
            ->assertForbidden();

        $this->actingAs($this->second)
            ->get(route('materials.show', $material))
            ->assertForbidden();
    }

    public function test_admin_can_assign_several_instructors_to_a_course(): void
    {
        $admin = User::factory()->admin()->create();
        $third = User::factory()->instructor()->create();

        $this->actingAs($admin)
            ->put(route('admin.courses.update', $this->course), [
                'title' => $this->course->title,
                'type' => 'free',
                'status' => 'published',
                'price' => 0,
                'currency' => 'USD',
                'instructor_ids' => [$third->id, $this->second->id],
            ])
            ->assertRedirect(route('admin.courses.index'));

        $this->course->refresh();

        $this->assertSame($third->id, $this->course->instructor_id);
        $this->assertEqualsCanonicalizing(
            [$third->id, $this->second->id],
            $this->course->instructors()->pluck('users.id')->all(),
        );
        $this->assertFalse($this->course->isTaughtBy($this->first));
    }
}
