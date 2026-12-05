<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\Enrollment;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCourseContentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A course with two instructors, each with a week, a lecture and a file.
     *
     * @return array{course: Course, sara: User, omar: User, saraWeek: CourseWeek, omarWeek: CourseWeek}
     */
    private function courseWithTwoInstructors(): array
    {
        $sara = User::factory()->instructor()->create(['name' => 'Dr. Sara']);
        $omar = User::factory()->instructor()->create(['name' => 'Dr. Omar']);
        $course = Course::factory()->free()->create(['instructor_id' => $sara->id]);
        $course->instructors()->syncWithoutDetaching([$omar->id]);

        $weeks = [];

        foreach ([$sara, $omar] as $instructor) {
            $week = CourseWeek::factory()->for($course)->ownedBy($instructor)->create(['title' => "Week of {$instructor->name}"]);
            $lecture = Lecture::factory()->for($week, 'week')->create(['title' => "Lecture of {$instructor->name}"]);
            LectureMaterial::factory()->for($lecture)->create(['title' => "File of {$instructor->name}"]);
            $weeks[] = $week;
        }

        return ['course' => $course, 'sara' => $sara, 'omar' => $omar, 'saraWeek' => $weeks[0], 'omarWeek' => $weeks[1]];
    }

    public function test_admin_sees_every_week_lecture_and_file_without_locked_cards(): void
    {
        ['course' => $course] = $this->courseWithTwoInstructors();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Show')
                ->has('weeks', 2)
                ->where('weeks.0.locked', false)
                ->where('weeks.1.locked', false)
                ->where('weeks.0.owner_name', 'Dr. Sara')
                ->where('weeks.1.owner_name', 'Dr. Omar')
                ->where('weeks.0.lectures.0.title', 'Lecture of Dr. Sara')
                ->where('weeks.1.lectures.0.materials.0.title', 'File of Dr. Omar')
                ->has('maxUpload'));
    }

    public function test_an_instructor_still_only_sees_his_own_weeks(): void
    {
        ['course' => $course, 'sara' => $sara] = $this->courseWithTwoInstructors();

        $this->actingAs($sara)
            ->get(route('instructor.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Instructor/Courses/Manage')
                ->has('weeks', 2)
                ->where('weeks.0.locked', false)
                ->where('weeks.0.lectures.0.title', 'Lecture of Dr. Sara')
                ->where('weeks.1.locked', true)
                ->where('weeks.1.lectures', []));
    }

    public function test_instructors_cannot_use_the_admin_content_routes(): void
    {
        ['course' => $course, 'sara' => $sara, 'omarWeek' => $omarWeek] = $this->courseWithTwoInstructors();

        $this->actingAs($sara)
            ->post(route('admin.weeks.store', $course), ['title' => 'Sneaky'])
            ->assertRedirect();

        $this->actingAs($sara)
            ->delete(route('admin.weeks.destroy', $omarWeek))
            ->assertRedirect();

        $this->assertDatabaseMissing('course_weeks', ['title' => 'Sneaky']);
        $this->assertModelExists($omarWeek);
    }

    public function test_admin_creates_weeks_and_lectures_and_goes_back_to_the_course_page(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();

        $this->actingAs($admin)
            ->post(route('admin.weeks.store', $course), ['title' => 'Week 1'])
            ->assertRedirect(route('admin.courses.show', $course));

        $week = CourseWeek::query()->where('course_id', $course->id)->firstOrFail();
        $this->assertSame($admin->id, $week->instructor_id);

        $this->actingAs($admin)
            ->post(route('admin.lectures.store', $week), [
                'title' => 'Intro',
                'description' => 'Welcome',
                'is_free_preview' => true,
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $lecture = Lecture::query()->where('course_week_id', $week->id)->firstOrFail();
        $this->assertTrue($lecture->is_free_preview);

        $this->actingAs($admin)
            ->patch(route('admin.lectures.update', $lecture), ['title' => 'Intro renamed'])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->actingAs($admin)
            ->patch(route('admin.weeks.update', $week), ['title' => 'Week one'])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertDatabaseHas('lectures', ['id' => $lecture->id, 'title' => 'Intro renamed']);
        $this->assertDatabaseHas('course_weeks', ['id' => $week->id, 'title' => 'Week one']);
    }

    public function test_admin_week_keeps_what_it_covers_and_the_course_page_shows_it(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();

        $this->actingAs($admin)
            ->post(route('admin.weeks.store', $course), [
                'title' => 'Week 9 — Routing',
                'description' => 'Static and dynamic routes',
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertDatabaseHas('course_weeks', [
            'course_id' => $course->id,
            'title' => 'Week 9 — Routing',
            'description' => 'Static and dynamic routes',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertInertia(fn ($page) => $page
                ->where('weeks.0.description', 'Static and dynamic routes'));

        $this->actingAs($admin)
            ->post(route('admin.weeks.store', $course), [
                'title' => 'Week 10',
                'description' => str_repeat('x', 1001),
            ])
            ->assertSessionHasErrors('description');
    }

    public function test_admin_uploads_and_deletes_files_in_any_instructors_lecture(): void
    {
        Storage::fake('local');

        ['course' => $course, 'omarWeek' => $omarWeek] = $this->courseWithTwoInstructors();
        $admin = User::factory()->admin()->create();
        $lecture = $omarWeek->lectures()->firstOrFail();

        foreach (['notes.pdf' => 'application/pdf', 'clip.mp4' => 'video/mp4', 'clip.webm' => 'video/webm', 'clip.mov' => 'video/quicktime'] as $name => $mime) {
            $this->actingAs($admin)
                ->post(route('admin.materials.store', $lecture), [
                    'file' => UploadedFile::fake()->create($name, 200, $mime),
                    'title' => "Admin {$name}",
                ])
                ->assertRedirect(route('admin.courses.show', $course));
        }

        $pdf = LectureMaterial::query()->where('title', 'Admin notes.pdf')->firstOrFail();
        $this->assertSame('pdf', $pdf->type->value);
        Storage::disk('local')->assertExists($pdf->path);
        $this->assertSame(5, $lecture->materials()->count());

        $this->actingAs($admin)
            ->delete(route('admin.materials.destroy', $pdf))
            ->assertRedirect(route('admin.courses.show', $course));

        Storage::disk('local')->assertMissing($pdf->path);
        $this->assertDatabaseMissing('lecture_materials', ['id' => $pdf->id]);
    }

    public function test_admin_upload_rejects_unsupported_files(): void
    {
        Storage::fake('local');

        ['omarWeek' => $omarWeek] = $this->courseWithTwoInstructors();
        $admin = User::factory()->admin()->create();
        $lecture = $omarWeek->lectures()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.materials.store', $lecture), [
                'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(1, $lecture->materials()->count());
    }

    public function test_admin_deletes_another_instructors_lecture_and_week_with_their_files(): void
    {
        Storage::fake('local');

        ['course' => $course, 'omarWeek' => $omarWeek] = $this->courseWithTwoInstructors();
        $admin = User::factory()->admin()->create();
        $lecture = $omarWeek->lectures()->firstOrFail();
        $path = 'course-materials/test/kept.pdf';
        Storage::disk('local')->put($path, 'x');
        $lecture->materials()->update(['path' => $path]);

        $this->actingAs($admin)
            ->delete(route('admin.lectures.destroy', $lecture))
            ->assertRedirect(route('admin.courses.show', $course));

        Storage::disk('local')->assertMissing($path);
        $this->assertModelMissing($lecture);

        $this->actingAs($admin)
            ->delete(route('admin.weeks.destroy', $omarWeek))
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertModelMissing($omarWeek);
    }

    public function test_admin_can_open_every_instructors_file_but_not_unauthorized_users(): void
    {
        Storage::fake('local');

        ['omarWeek' => $omarWeek, 'sara' => $sara] = $this->courseWithTwoInstructors();
        $admin = User::factory()->admin()->create();
        $material = $omarWeek->lectures()->firstOrFail()->materials()->firstOrFail();
        Storage::disk('local')->put($material->path, 'content');

        $this->actingAs($admin)->get(route('materials.show', $material))->assertOk();
        $this->actingAs($sara)->get(route('materials.show', $material))->assertForbidden();
    }

    public function test_enrolled_students_are_sent_for_the_card_layout(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $student = User::factory()->student()->create(['name' => 'Alice Example']);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertInertia(fn ($page) => $page
                ->has('students', 1)
                ->where('students.0.name', 'Alice Example')
                ->has('batches', 0)
                ->where('can.generateCertificates', true));
    }
}
