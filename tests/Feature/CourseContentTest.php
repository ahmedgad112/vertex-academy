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
use Tests\TestCase;

class CourseContentTest extends TestCase
{
    use RefreshDatabase;

    private function assignedCourse(User $instructor): Course
    {
        return Course::factory()->free()->create(['instructor_id' => $instructor->id]);
    }

    public function test_instructor_only_sees_courses_assigned_to_him(): void
    {
        $instructor = User::factory()->instructor()->create();
        $mine = $this->assignedCourse($instructor);
        $other = Course::factory()->free()->create([
            'instructor_id' => User::factory()->instructor()->create()->id,
        ]);

        $this->actingAs($instructor)
            ->get(route('instructor.courses.index'))
            ->assertOk()
            ->assertSee($mine->title)
            ->assertDontSee($other->title);
    }

    public function test_instructor_cannot_open_course_assigned_to_someone_else(): void
    {
        $instructor = User::factory()->instructor()->create();
        $other = Course::factory()->free()->create([
            'instructor_id' => User::factory()->instructor()->create()->id,
        ]);

        $this->actingAs($instructor)
            ->get(route('instructor.courses.show', $other))
            ->assertForbidden();

        $this->actingAs($instructor)
            ->post(route('instructor.weeks.store', $other), ['title' => 'Intruder week'])
            ->assertForbidden();

        $this->assertDatabaseMissing('course_weeks', ['title' => 'Intruder week']);
    }

    public function test_instructor_cannot_create_courses(): void
    {
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($instructor)
            ->post('/instructor/courses', ['title' => 'Mine'])
            ->assertStatus(405);
    }

    public function test_instructor_can_manage_weeks_and_lectures(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = $this->assignedCourse($instructor);

        $this->actingAs($instructor)
            ->post(route('instructor.weeks.store', $course), ['title' => 'Week 1'])
            ->assertRedirect(route('instructor.courses.show', $course));

        $week = CourseWeek::where('course_id', $course->id)->firstOrFail();

        $this->actingAs($instructor)
            ->post(route('instructor.lectures.store', $week), ['title' => 'Intro', 'description' => 'Welcome'])
            ->assertRedirect(route('instructor.courses.show', $course));

        $lecture = Lecture::where('course_week_id', $week->id)->firstOrFail();

        $this->actingAs($instructor)
            ->patch(route('instructor.lectures.update', $lecture), ['title' => 'Intro renamed'])
            ->assertRedirect();

        $this->assertDatabaseHas('lectures', ['id' => $lecture->id, 'title' => 'Intro renamed']);

        $this->actingAs($instructor)
            ->get(route('instructor.courses.show', $course))
            ->assertOk();

        $this->actingAs($instructor)
            ->delete(route('instructor.weeks.destroy', $week))
            ->assertRedirect();

        $this->assertDatabaseMissing('course_weeks', ['id' => $week->id]);
        $this->assertDatabaseMissing('lectures', ['id' => $lecture->id]);
    }

    public function test_instructor_can_upload_and_delete_pdf_and_video(): void
    {
        Storage::fake('local');

        $instructor = User::factory()->instructor()->create();
        $course = $this->assignedCourse($instructor);
        $lecture = Lecture::factory()->for(CourseWeek::factory()->for($course)->ownedBy($instructor), 'week')->create();

        $this->actingAs($instructor)
            ->post(route('instructor.materials.store', $lecture), [
                'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
                'title' => 'Lecture notes',
            ])
            ->assertRedirect(route('instructor.courses.show', $course));

        $this->actingAs($instructor)
            ->post(route('instructor.materials.store', $lecture), [
                'file' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
            ])
            ->assertRedirect();

        $pdf = LectureMaterial::where('title', 'Lecture notes')->firstOrFail();
        $this->assertSame('pdf', $pdf->type->value);
        Storage::disk('local')->assertExists($pdf->path);
        $this->assertSame(2, $lecture->materials()->count());

        $this->actingAs($instructor)
            ->delete(route('instructor.materials.destroy', $pdf))
            ->assertRedirect();

        Storage::disk('local')->assertMissing($pdf->path);
        $this->assertDatabaseMissing('lecture_materials', ['id' => $pdf->id]);
    }

    public function test_upload_rejects_unsupported_file_types(): void
    {
        Storage::fake('local');

        $instructor = User::factory()->instructor()->create();
        $course = $this->assignedCourse($instructor);
        $lecture = Lecture::factory()->for(CourseWeek::factory()->for($course)->ownedBy($instructor), 'week')->create();

        $this->actingAs($instructor)
            ->post(route('instructor.materials.store', $lecture), [
                'file' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, $lecture->materials()->count());
    }

    public function test_material_files_are_only_available_to_authorized_users(): void
    {
        Storage::fake('local');

        $instructor = User::factory()->instructor()->create();
        $course = $this->assignedCourse($instructor);
        $lecture = Lecture::factory()->for(CourseWeek::factory()->for($course)->ownedBy($instructor), 'week')->create();

        $path = 'course-materials/'.$course->id.'/test.pdf';
        Storage::disk('local')->put($path, 'pdf-content');
        $material = LectureMaterial::factory()->for($lecture)->create(['path' => $path]);

        $enrolled = User::factory()->student()->create();
        $this->actingAs($enrolled)->post(route('student.courses.enroll', $course->slug));

        $outsider = User::factory()->student()->create();
        $otherInstructor = User::factory()->instructor()->create();

        $this->actingAs($enrolled)->get(route('materials.show', $material))->assertOk();
        $this->actingAs($instructor)->get(route('materials.show', $material))->assertOk();
        $this->actingAs($outsider)->get(route('materials.show', $material))->assertForbidden();
        $this->actingAs($otherInstructor)->get(route('materials.show', $material))->assertForbidden();
        auth()->logout();
        $this->get(route('materials.show', $material))->assertRedirect();
    }

    public function test_learning_page_requires_unlocked_enrollment(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = $this->assignedCourse($instructor);
        CourseWeek::factory()->for($course)->ownedBy($instructor)->has(Lecture::factory()->count(1), 'lectures')->create();

        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.courses.learn', $course->slug))
            ->assertRedirect(route('student.courses.show', $course->slug));

        $this->actingAs($student)->post(route('student.courses.enroll', $course->slug));

        $this->actingAs($student)
            ->get(route('student.courses.learn', $course->slug))
            ->assertOk();
    }
}
