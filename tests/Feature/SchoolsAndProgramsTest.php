<?php

namespace Tests\Feature;

use App\Actions\Site\ImportSchoolsAndPrograms;
use App\Enums\ProgramKind;
use App\Enums\SiteSection;
use App\Models\Course;
use App\Models\Program;
use App\Models\School;
use App\Models\SiteItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolsAndProgramsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_school_has_programs_and_a_program_belongs_to_a_school_and_has_courses(): void
    {
        $school = School::factory()->create();
        $program = Program::factory()->create(['school_id' => $school->id]);
        $course = Course::factory()->create(['program_id' => $program->id]);

        $this->assertTrue($school->programs->contains($program));
        $this->assertTrue($program->school->is($school));
        $this->assertTrue($program->courses->contains($course));
        $this->assertTrue($course->program->is($program));
        $this->assertTrue($school->courses->contains($course));
        $this->assertSame(ProgramKind::Training, $program->kind);
    }

    public function test_a_course_without_a_program_is_allowed_and_deleting_a_program_keeps_its_courses(): void
    {
        $program = Program::factory()->create();
        $linked = Course::factory()->create(['program_id' => $program->id]);
        $free = Course::factory()->create();

        $this->assertNull($free->program);

        $program->delete();

        $this->assertNull($linked->fresh()->program_id);
        $this->assertModelExists($linked);
    }

    public function test_slugs_are_generated_and_unique(): void
    {
        $first = School::factory()->create(['name_en' => 'Same Name']);
        $second = School::factory()->create(['name_en' => 'Same Name']);

        $this->assertSame('same-name', $first->slug);
        $this->assertSame('same-name-2', $second->slug);
    }

    public function test_import_copies_schools_and_programs_and_assigns_each_program_a_school(): void
    {
        $quality = SiteItem::factory()->inSection(SiteSection::Schools)->create([
            'slug' => 'quality-patient-safety-accreditation',
            'title_en' => 'Quality Management, Patient Safety and Accreditation',
            'title_ar' => 'الجودة وسلامة المرضى والاعتماد',
            'body_en' => 'Quality body',
        ]);
        $laboratory = SiteItem::factory()->inSection(SiteSection::Schools)->create([
            'slug' => 'laboratory-medicine',
            'title_en' => 'Laboratory Medicine',
            'title_ar' => 'طب المختبرات',
        ]);

        $iso = SiteItem::factory()->inSection(SiteSection::TrainingPrograms)->create([
            'title_en' => 'Comprehensive ISO 15189:22 Accreditation Program',
            'title_ar' => 'البرنامج الشامل',
            'image_path' => 'site/training-b1.jpeg',
        ]);
        $flow = SiteItem::factory()->inSection(SiteSection::ShortCourses)->create([
            'title_en' => 'Flow Cytometry from Basic to Clinical Practice',
        ]);
        $diploma = SiteItem::factory()->inSection(SiteSection::CertificationPrograms)->create([
            'title_en' => 'Laboratory Diploma for Quality and Blood Bank',
        ]);
        $unknown = SiteItem::factory()->inSection(SiteSection::TrainingPrograms)->create([
            'title_en' => 'A program nobody classified',
        ]);

        $result = app(ImportSchoolsAndPrograms::class)->handle();

        $this->assertSame(2, $result['schools']);
        $this->assertSame(4, $result['programs']);

        $this->assertSame('Quality Management, Patient Safety and Accreditation', School::query()->where('legacy_site_item_id', $quality->id)->value('name_en'));
        $this->assertSame('طب المختبرات', School::query()->where('legacy_site_item_id', $laboratory->id)->value('name_ar'));

        $isoProgram = Program::query()->where('legacy_site_item_id', $iso->id)->firstOrFail();
        $this->assertSame(ProgramKind::Training, $isoProgram->kind);
        $this->assertSame('quality-patient-safety-accreditation', $isoProgram->school->slug);
        $this->assertSame('البرنامج الشامل', $isoProgram->name_ar);
        $this->assertSame('site/training-b1.jpeg', $isoProgram->image_path);

        $this->assertSame('laboratory-medicine', Program::query()->where('legacy_site_item_id', $flow->id)->firstOrFail()->school->slug);
        $this->assertSame(ProgramKind::ShortCourse, Program::query()->where('legacy_site_item_id', $flow->id)->firstOrFail()->kind);
        $this->assertSame(ProgramKind::Certification, Program::query()->where('legacy_site_item_id', $diploma->id)->firstOrFail()->kind);
        $this->assertNull(Program::query()->where('legacy_site_item_id', $unknown->id)->firstOrFail()->school_id);

        $this->assertDatabaseCount('site_items', 6);
    }

    public function test_import_links_the_iso_course_and_can_run_twice(): void
    {
        SiteItem::factory()->inSection(SiteSection::TrainingPrograms)->create([
            'title_en' => ImportSchoolsAndPrograms::ISO_PROGRAM,
        ]);
        $course = Course::factory()->create(['slug' => ImportSchoolsAndPrograms::ISO_COURSE_SLUG]);
        $other = Course::factory()->create();

        $first = app(ImportSchoolsAndPrograms::class)->handle();
        $second = app(ImportSchoolsAndPrograms::class)->handle();

        $this->assertSame(1, $first['courses_linked']);
        $this->assertSame(0, $second['programs']);
        $this->assertSame(0, $second['courses_linked']);
        $this->assertSame(1, Program::query()->count());
        $this->assertSame(ImportSchoolsAndPrograms::ISO_PROGRAM, $course->fresh()->program->name_en);
        $this->assertNull($other->fresh()->program_id);
    }

    public function test_public_pages_read_programs_from_the_new_tables(): void
    {
        $school = School::factory()->create();
        Program::factory()->ofKind(ProgramKind::Training)->create(['school_id' => $school->id, 'name_en' => 'Visible training']);
        Program::factory()->ofKind(ProgramKind::Training)->unpublished()->create(['school_id' => $school->id, 'name_en' => 'Hidden training']);
        Program::factory()->ofKind(ProgramKind::ShortCourse)->create(['school_id' => $school->id, 'name_en' => 'Visible short course']);
        $certification = Program::factory()->ofKind(ProgramKind::Certification)->withoutSchool()->create(['name_en' => 'Visible diploma']);

        $legacy = SiteItem::factory()->inSection(SiteSection::CertificationPrograms)->create();
        $certification->update(['legacy_site_item_id' => $legacy->id]);
        SiteItem::factory()->inSection(SiteSection::ProgramWaves)->create(['parent_id' => $legacy->id, 'title_en' => 'Wave 1']);

        // Rows that only exist in the old table are no longer shown.
        SiteItem::factory()->inSection(SiteSection::TrainingPrograms)->create(['title_en' => 'Old row']);

        $this->get(route('experience'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('site.trainings', 1)
                ->where('site.trainings.0.title', 'Visible training')
                ->has('site.certifications', 1)
                ->where('site.certifications.0.title', 'Visible diploma')
                ->where('site.certifications.0.waves.0.title', 'Wave 1'));

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('site.schools', 1));

        $this->get(route('schools.index'))
            ->assertInertia(fn ($page) => $page
                ->has('site.shortCourses', 1)
                ->where('site.shortCourses.0.title', 'Visible short course'));
    }

    public function test_program_titles_follow_the_locale_with_a_fallback(): void
    {
        Program::factory()->ofKind(ProgramKind::ShortCourse)->create(['name_en' => 'English only', 'name_ar' => null]);

        $this->withSession(['locale' => 'ar'])
            ->get(route('schools.index'))
            ->assertInertia(fn ($page) => $page->where('site.shortCourses.0.title', 'English only'));
    }

    public function test_retired_site_sections_cannot_be_edited_any_more_but_their_rows_are_kept(): void
    {
        $admin = User::factory()->admin()->create();
        $item = SiteItem::factory()->inSection(SiteSection::Schools)->create();

        $this->actingAs($admin)
            ->get(route('admin.site.items.create', SiteSection::Schools))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::TrainingPrograms), ['title_en' => 'New'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.site.items.update', $item), ['title_en' => 'Changed'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.site.items.destroy', $item))
            ->assertForbidden();

        $this->assertModelExists($item);

        $this->actingAs($admin)
            ->get(route('admin.site.items.index', SiteSection::Schools))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('section.retired', true));
    }

    public function test_children_sections_stay_editable(): void
    {
        $admin = User::factory()->admin()->create();
        $legacy = SiteItem::factory()->inSection(SiteSection::Schools)->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::Divisions), [
                'title_en' => 'New division',
                'parent_id' => $legacy->id,
            ])
            ->assertRedirect(route('admin.site.items.index', SiteSection::Divisions));

        $this->assertDatabaseHas('site_items', ['title_en' => 'New division', 'parent_id' => $legacy->id]);
    }
}
