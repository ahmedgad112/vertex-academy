<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\User;
use App\Support\CourseCoverProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicCoursesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_published_courses(): void
    {
        $admin = User::factory()->admin()->create();
        Course::factory()->create([
            'title' => 'Comprehensive Accreditation Program - ISO 15189',
            'instructor_id' => $admin->id,
            'status' => CourseStatus::Published,
            'published_at' => now(),
            'summary' => 'Lab accreditation pathway',
        ]);
        Course::factory()->create([
            'title' => 'Draft Course',
            'instructor_id' => $admin->id,
            'status' => CourseStatus::Draft,
            'published_at' => null,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->has('courses', 1)
                ->where('courses.0.title', 'Comprehensive Accreditation Program - ISO 15189'));
    }

    public function test_public_courses_index_groups_and_filters_by_type(): void
    {
        $admin = User::factory()->admin()->create();
        Course::factory()->create([
            'title' => 'Free Intro',
            'instructor_id' => $admin->id,
            'type' => CourseType::Free,
            'status' => CourseStatus::Published,
            'published_at' => now(),
        ]);
        Course::factory()->create([
            'title' => 'Paid Mastery',
            'instructor_id' => $admin->id,
            'type' => CourseType::Paid,
            'status' => CourseStatus::Published,
            'published_at' => now(),
        ]);

        $this->get(route('courses.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/CoursesIndex')
                ->has('courses', 2)
                ->has('grouped.free', 1)
                ->has('grouped.paid', 1));

        $this->get(route('courses.index', ['type' => 'paid']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('courses', 1)
                ->where('courses.0.title', 'Paid Mastery')
                ->where('filters.type', 'paid'));
    }

    public function test_public_course_page_shows_published_course_details(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create([
            'title' => 'Comprehensive Accreditation Program - ISO 15189',
            'slug' => 'comprehensive-accreditation-program-iso-15189',
            'instructor_id' => $admin->id,
            'status' => CourseStatus::Published,
            'published_at' => now(),
            'summary' => 'Lab accreditation pathway',
        ]);

        $this->get(route('courses.show', $course->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/CourseShow')
                ->where('course.title', 'Comprehensive Accreditation Program - ISO 15189')
                ->where('course.summary', 'Lab accreditation pathway'));
    }

    public function test_admin_can_upload_a_compressed_course_cover(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create([
            'instructor_id' => $admin->id,
            'status' => CourseStatus::Published,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.courses.update', $course), [
                '_method' => 'put',
                'title' => $course->title,
                'summary' => $course->summary,
                'description' => $course->description,
                'type' => $course->type->value,
                'status' => $course->status->value,
                'price' => $course->price_cents / 100,
                'currency' => $course->currency,
                'duration_hours' => $course->duration_hours,
                'level' => $course->level,
                'instructor_ids' => [$admin->id],
                'cover' => UploadedFile::fake()->image('cover.jpg', 1600, 1200),
            ])
            ->assertRedirect(route('admin.courses.index'));

        $course->refresh();

        $this->assertNotNull($course->thumbnail_path);
        $this->assertSame(CourseCoverProcessor::DIRECTORY.'/'.$course->id.'.jpg', $course->thumbnail_path);
        Storage::disk('public')->assertExists($course->thumbnail_path);
        $this->assertNotNull($course->imageUrl());
    }

    public function test_unpublished_course_is_not_publicly_visible(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create([
            'instructor_id' => $admin->id,
            'status' => CourseStatus::Draft,
            'slug' => 'hidden-course',
        ]);

        $this->get(route('courses.show', $course->slug))->assertNotFound();
    }
}
