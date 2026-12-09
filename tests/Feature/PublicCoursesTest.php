<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\Program;
use App\Models\School;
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
                ->has('courses', 2));

        $this->get(route('courses.index', ['type' => 'paid']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('courses', 1)
                ->where('courses.0.title', 'Paid Mastery')
                ->where('filters.type', 'paid'));
    }

    public function test_public_courses_can_be_filtered_by_school_and_specialty(): void
    {
        $laboratory = School::factory()->create(['name_en' => 'Laboratory Medicine', 'slug' => 'laboratory-medicine']);
        $quality = School::factory()->create(['name_en' => 'Quality', 'slug' => 'quality']);
        $bloodBank = Program::factory()->create(['school_id' => $laboratory->id, 'name_en' => 'Blood Bank']);
        $parasitology = Program::factory()->create(['school_id' => $laboratory->id, 'name_en' => 'Parasitology']);
        $accreditation = Program::factory()->create(['school_id' => $quality->id, 'name_en' => 'Accreditation']);

        $this->publishedCourse('Blood Bank Basics', $bloodBank);
        $this->publishedCourse('Parasites 101', $parasitology);
        $this->publishedCourse('ISO 15189', $accreditation);
        $this->publishedCourse('Unlinked Course');

        $this->get(route('courses.index', ['school' => 'laboratory-medicine']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('courses', 2)
                ->where('filters.school', 'laboratory-medicine')
                ->where('filters.program', null));

        $this->get(route('courses.index', ['program' => $parasitology->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('courses', 1)
                ->where('courses.0.title', 'Parasites 101')
                ->where('courses.0.program.title', 'Parasitology')
                ->where('courses.0.school.slug', 'laboratory-medicine')
                ->where('filters.school', 'laboratory-medicine')
                ->where('filters.program', $parasitology->id));

        $this->get(route('courses.index'))
            ->assertInertia(fn ($page) => $page
                ->has('courses', 4)
                ->where('schools.0.slug', 'laboratory-medicine')
                ->where('schools.0.count', 2)
                ->has('schools.0.programs', 2)
                ->where('schools.1.count', 1));
    }

    public function test_public_courses_can_be_searched_by_title_or_instructor(): void
    {
        $instructor = User::factory()->admin()->create(['name' => 'Dr. Nadia Fawzy']);
        $this->publishedCourse('Flow Cytometry', null, $instructor);
        $this->publishedCourse('Semen Analysis');

        $this->get(route('courses.index', ['q' => 'cytometry']))
            ->assertInertia(fn ($page) => $page->has('courses', 1)->where('filters.q', 'cytometry'));

        $this->get(route('courses.index', ['q' => 'Nadia']))
            ->assertInertia(fn ($page) => $page->has('courses', 1)->where('courses.0.title', 'Flow Cytometry'));
    }

    public function test_unknown_or_unpublished_filters_are_ignored(): void
    {
        $hidden = School::factory()->unpublished()->create(['slug' => 'hidden-school']);
        $this->publishedCourse('Visible Course');

        $this->get(route('courses.index', ['school' => $hidden->slug, 'program' => 999, 'type' => 'nope']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('courses', 1)
                ->where('filters.school', null)
                ->where('filters.program', null)
                ->where('filters.type', null));
    }

    public function test_public_courses_can_be_filtered_and_sorted_by_price(): void
    {
        $this->publishedCourse('Free Course')->update(['price_cents' => 0]);
        $this->publishedCourse('Mid Course')->update(['price_cents' => 50000]);
        $this->publishedCourse('Premium Course')->update(['price_cents' => 150000]);

        $this->get(route('courses.index', ['min_price' => 100, 'max_price' => 1000]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('courses', 1)
                ->where('courses.0.title', 'Mid Course')
                ->where('filters.min_price', 100)
                ->where('filters.max_price', 1000)
                ->where('priceRange.min', 0)
                ->where('priceRange.max', 1500));

        $this->get(route('courses.index', ['max_price' => 0]))
            ->assertInertia(fn ($page) => $page->has('courses', 1)->where('courses.0.title', 'Free Course'));

        $this->get(route('courses.index', ['sort' => 'price_desc']))
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort', 'price_desc')
                ->where('courses.0.title', 'Premium Course')
                ->where('courses.2.title', 'Free Course'));

        $this->get(route('courses.index', ['sort' => 'price_asc', 'min_price' => 'abc', 'max_price' => -5]))
            ->assertInertia(fn ($page) => $page
                ->where('filters.min_price', null)
                ->where('filters.max_price', 0)
                ->where('courses.0.title', 'Free Course'));
    }

    public function test_admin_links_a_course_to_a_specialty(): void
    {
        $admin = User::factory()->admin()->create();
        $program = Program::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'title' => 'Linked Course',
                'type' => 'free',
                'status' => 'published',
                'currency' => 'USD',
                'program_id' => $program->id,
            ])
            ->assertRedirect(route('admin.courses.index'));

        $this->assertDatabaseHas('courses', ['title' => 'Linked Course', 'program_id' => $program->id]);

        $this->actingAs($admin)
            ->post(route('admin.courses.store'), [
                'title' => 'Broken Link',
                'type' => 'free',
                'status' => 'published',
                'currency' => 'USD',
                'program_id' => 999,
            ])
            ->assertSessionHasErrors('program_id');
    }

    private function publishedCourse(string $title, ?Program $program = null, ?User $instructor = null): Course
    {
        return Course::factory()->create([
            'title' => $title,
            'program_id' => $program?->id,
            'instructor_id' => ($instructor ?? User::factory()->admin()->create())->id,
            'status' => CourseStatus::Published,
            'published_at' => now(),
        ]);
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
