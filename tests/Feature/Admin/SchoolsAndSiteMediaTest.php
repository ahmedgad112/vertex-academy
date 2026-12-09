<?php

namespace Tests\Feature\Admin;

use App\Enums\ProgramKind;
use App\Models\Program;
use App\Models\School;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SchoolsAndSiteMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    public function test_admin_can_create_a_school_with_a_photo(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.schools.store'), [
                'name_en' => 'School of Surgery',
                'name_ar' => 'مدرسة الجراحة',
                'description_en' => 'Hands-on surgical training.',
                'is_published' => '1',
                'image' => UploadedFile::fake()->image('school.jpg'),
            ])
            ->assertRedirect();

        $school = School::query()->where('name_en', 'School of Surgery')->firstOrFail();
        $this->assertNotNull($school->slug);
        $this->assertTrue($school->is_published);
        Storage::disk('uploads')->assertExists($school->image_path);
    }

    public function test_admin_can_add_edit_and_delete_a_specialty_inside_a_school(): void
    {
        $admin = User::factory()->admin()->create();
        $school = School::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.programs.store', $school), [
                'kind' => ProgramKind::Certification->value,
                'name_en' => 'Orthopaedics',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.schools.edit', $school));

        $program = $school->programs()->firstOrFail();
        $this->assertSame('Orthopaedics', $program->name_en);

        $this->actingAs($admin)
            ->put(route('admin.programs.update', $program), [
                'kind' => ProgramKind::Training->value,
                'name_en' => 'Orthopaedic surgery',
                'is_published' => '0',
            ])
            ->assertRedirect(route('admin.schools.edit', $school));

        $program->refresh();
        $this->assertSame('Orthopaedic surgery', $program->name_en);
        $this->assertSame(ProgramKind::Training, $program->kind);
        $this->assertFalse($program->is_published);

        $this->actingAs($admin)->delete(route('admin.programs.destroy', $program))->assertRedirect();
        $this->assertModelMissing($program);
    }

    public function test_admin_can_reorder_and_hide_schools(): void
    {
        $admin = User::factory()->admin()->create();
        $first = School::factory()->create(['sort_order' => 1]);
        $second = School::factory()->create(['sort_order' => 2]);

        $this->actingAs($admin)->patch(route('admin.schools.move', $second), ['direction' => 'up']);
        $this->assertLessThan($first->fresh()->sort_order, $second->fresh()->sort_order);

        $this->actingAs($admin)->patch(route('admin.schools.toggle', $first));
        $this->assertFalse($first->fresh()->is_published);

        $this->actingAs($admin)
            ->get(route('admin.schools.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Schools/Index')
                ->where('schools.0.id', $second->id)
                ->where('schools.1.programs_count', 0));
    }

    public function test_deleting_a_school_keeps_its_specialties(): void
    {
        $admin = User::factory()->admin()->create();
        $school = School::factory()->create();
        $program = Program::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin)->delete(route('admin.schools.destroy', $school))->assertRedirect(route('admin.schools.index'));

        $this->assertModelMissing($school);
        $this->assertNull($program->fresh()->school_id);
    }

    public function test_uploaded_page_photo_replaces_the_default_and_reset_restores_it(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.site.photos.update', 'faq_banner'), ['image' => UploadedFile::fake()->image('banner.jpg')])
            ->assertRedirect();

        $this->get(route('faq'))->assertInertia(fn (Assert $page) => $page
            ->where('sitePhotos.faq_banner', fn (string $url) => str_contains($url, 'site-photos/'))
            ->where('sitePhotos.home_hero', '/images/site/home-hero.jpg'));

        $this->actingAs($admin)->delete(route('admin.site.photos.reset', 'faq_banner'))->assertRedirect();

        $this->get(route('faq'))->assertInertia(fn (Assert $page) => $page->where('sitePhotos.faq_banner', '/images/site/consult.jpg'));
    }

    public function test_unknown_photo_slot_is_not_found(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.site.photos.update', 'nope'), ['image' => UploadedFile::fake()->image('x.jpg')])
            ->assertNotFound();
    }

    public function test_admin_wording_overrides_the_translation_file_and_can_be_restored(): void
    {
        $admin = User::factory()->admin()->create();
        $original = Locale::translations('en')['nav.faq'];

        $this->actingAs($admin)
            ->put(route('admin.site.wording.update'), ['entries' => [['key' => 'nav.faq', 'en' => 'Questions', 'ar' => null]]])
            ->assertRedirect();

        $this->assertSame('Questions', Locale::translations('en')['nav.faq']);

        $this->actingAs($admin)
            ->put(route('admin.site.wording.update'), ['entries' => [['key' => 'nav.faq', 'en' => $original, 'ar' => null]]]);

        $this->assertSame($original, Locale::translations('en')['nav.faq']);
    }

    public function test_wording_outside_the_public_site_cannot_be_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $original = Locale::translations('en')['admin.wording.title'];

        $this->actingAs($admin)
            ->put(route('admin.site.wording.update'), ['entries' => [['key' => 'admin.wording.title', 'en' => 'Hacked', 'ar' => null]]]);

        $this->assertSame($original, Locale::translations('en')['admin.wording.title']);
    }

    public function test_non_admins_cannot_manage_schools(): void
    {
        $learner = User::factory()->learner()->create();

        $this->actingAs($learner)->get(route('admin.schools.index'))->assertRedirect();
        $this->actingAs($learner)->post(route('admin.schools.store'), ['name_en' => 'X'])->assertRedirect();
        $this->assertDatabaseMissing('schools', ['name_en' => 'X']);
    }
}
