<?php

namespace Tests\Feature;

use App\Enums\SiteSection;
use App\Models\School;
use App\Models\SiteContent;
use App\Models\SiteItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_published_items_only(): void
    {
        SiteItem::factory()->inSection(SiteSection::News)->create(['title_en' => 'Visible news']);
        SiteItem::factory()->inSection(SiteSection::News)->unpublished()->create(['title_en' => 'Hidden news']);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->has('site.news', 1)
                ->where('site.news.0.title', 'Visible news'));
    }

    public function test_home_page_uses_default_texts_until_the_admin_overrides_them(): void
    {
        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page->where('site.texts', fn ($texts) => $texts['about.eyebrow'] === 'Who are we?'));

        SiteContent::create(['key' => 'about.eyebrow', 'value_en' => 'About VERTEX', 'value_ar' => 'عن فيرتكس']);

        $this->get(route('home'))
            ->assertInertia(fn ($page) => $page->where('site.texts', fn ($texts) => $texts['about.eyebrow'] === 'About VERTEX'));
    }

    public function test_items_fall_back_to_the_other_language_when_empty(): void
    {
        SiteItem::factory()->inSection(SiteSection::MissionPoints)->create([
            'title_en' => 'Only English',
            'title_ar' => null,
        ]);

        $this->withSession(['locale' => 'ar'])
            ->get(route('about'))
            ->assertInertia(fn ($page) => $page->where('site.missionPoints.0.title', 'Only English'));
    }

    public function test_schools_pages_show_divisions_of_a_school(): void
    {
        $legacy = SiteItem::factory()->inSection(SiteSection::Schools)->create(['title_en' => 'Laboratory Medicine']);
        $school = School::factory()->create([
            'name_en' => 'Laboratory Medicine',
            'slug' => 'laboratory-medicine',
            'legacy_site_item_id' => $legacy->id,
        ]);
        SiteItem::factory()->inSection(SiteSection::Divisions)->create([
            'parent_id' => $legacy->id,
            'title_en' => 'Blood Transfusion',
            'body_en' => "Diploma one\nDiploma two",
        ]);

        $this->get(route('schools.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Schools/Index')->has('site.schools', 1));

        $this->get(route('schools.show', $school->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Schools/Show')
                ->where('school.title', 'Laboratory Medicine')
                ->has('school.divisions', 1)
                ->where('school.divisions.0.diplomas', ['Diploma one', 'Diploma two']));
    }

    public function test_unknown_or_unpublished_school_returns_not_found(): void
    {
        $school = School::factory()->unpublished()->create();

        $this->get(route('schools.show', $school->slug))->assertNotFound();
        $this->get(route('schools.show', 'missing'))->assertNotFound();
    }
}
