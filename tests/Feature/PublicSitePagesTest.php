<?php

namespace Tests\Feature;

use App\Enums\SiteSection;
use App\Models\SiteItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicSitePagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: SiteSection, 3: string}>
     */
    public static function pagesWithTheirSections(): array
    {
        return [
            'about' => ['about', 'Site/About', SiteSection::CoreObjectives, 'objectives'],
            'leadership' => ['leadership', 'Site/Leadership', SiteSection::AdvisoryBoard, 'advisors'],
            'news' => ['news', 'Site/News', SiteSection::News, 'news'],
            'webinars' => ['webinars', 'Site/Webinars', SiteSection::Webinars, 'webinars'],
        ];
    }

    #[DataProvider('pagesWithTheirSections')]
    public function test_each_page_lists_only_published_items_of_its_section(
        string $routeName,
        string $component,
        SiteSection $section,
        string $prop,
    ): void {
        SiteItem::factory()->inSection($section)->create(['title_en' => 'Visible item']);
        SiteItem::factory()->inSection($section)->unpublished()->create(['title_en' => 'Hidden item']);

        $this->get(route($routeName))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component($component)
                ->has("site.{$prop}", 1)
                ->where("site.{$prop}.0.title", 'Visible item')
                ->has('site.texts'));
    }

    public function test_experience_and_contact_pages_render(): void
    {
        $this->get(route('experience'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Site/Experience')
                ->has('site.certifications')
                ->has('site.trainings'));

        $this->get(route('contact'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Site/Contact')
                ->where('site.texts', fn ($texts) => $texts['contact.title'] === 'Begin your VERTEX journey'));
    }

    public function test_home_page_only_carries_the_news_bar_and_school_preview(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Home')
                ->has('site', 3)
                ->has('site.texts')
                ->has('site.news')
                ->has('site.schools'));
    }

    public function test_webinars_are_no_longer_sent_to_the_schools_page(): void
    {
        $this->get(route('schools.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->missing('site.webinars'));
    }

    public function test_each_leader_has_a_profile_page_with_the_rest_of_the_team(): void
    {
        $founder = SiteItem::factory()->inSection(SiteSection::Leadership)->create([
            'title_en' => 'Prof. Rania',
            'body_en' => 'First line
Second line',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);
        SiteItem::factory()->inSection(SiteSection::Leadership)->create(['title_en' => 'Dr. Amira']);
        SiteItem::factory()->inSection(SiteSection::Leadership)->unpublished()->create(['title_en' => 'Hidden']);
        SiteItem::factory()->inSection(SiteSection::AdvisoryBoard)->create(['title_en' => 'Advisor']);

        $this->get(route('leadership.show', $founder))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Site/Person')
                ->where('site.person.title', 'Prof. Rania')
                ->where('site.person.section', 'leadership')
                ->where('site.person.video_url', 'https://youtu.be/dQw4w9WgXcQ')
                ->has('site.others', 1)
                ->where('site.others.0.title', 'Dr. Amira'));
    }

    public function test_advisory_members_also_have_a_profile_page(): void
    {
        $advisor = SiteItem::factory()->inSection(SiteSection::AdvisoryBoard)->create(['title_en' => 'Advisor']);

        $this->get(route('leadership.show', $advisor))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('site.person.section', 'advisory_board'));
    }

    public function test_profile_pages_hide_unpublished_people_and_other_sections(): void
    {
        $hidden = SiteItem::factory()->inSection(SiteSection::Leadership)->unpublished()->create();
        $news = SiteItem::factory()->inSection(SiteSection::News)->create();

        $this->get(route('leadership.show', $hidden))->assertNotFound();
        $this->get(route('leadership.show', $news))->assertNotFound();
    }

    public function test_faq_page_groups_published_questions_by_category(): void
    {
        SiteItem::factory()->inSection(SiteSection::Faq)->create(['title_en' => 'How do I enroll?', 'subtitle_en' => 'Enrollment', 'body_en' => 'Pick a course.']);
        SiteItem::factory()->inSection(SiteSection::Faq)->create(['title_en' => 'Is there a refund?', 'subtitle_en' => 'Enrollment']);
        SiteItem::factory()->inSection(SiteSection::Faq)->create(['title_en' => 'Who are you?', 'subtitle_en' => null]);
        SiteItem::factory()->inSection(SiteSection::Faq)->unpublished()->create(['title_en' => 'Hidden question']);

        $this->get(route('faq'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Site/Faq')
                ->has('site.groups', 2)
                ->where('site.groups.0.category', 'Enrollment')
                ->has('site.groups.0.questions', 2)
                ->where('site.groups.0.questions.0.body', 'Pick a course.')
                ->where('site.groups.1.category', null)
                ->where('site.groups.1.questions.0.title', 'Who are you?'));
    }
}
