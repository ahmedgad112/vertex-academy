<?php

namespace Tests\Feature\Admin;

use App\Enums\SiteSection;
use App\Models\SiteItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteItemQuickActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_hide_and_show_an_item_without_opening_the_form(): void
    {
        $admin = User::factory()->admin()->create();
        $item = SiteItem::factory()->inSection(SiteSection::Faq)->create();

        $this->actingAs($admin)
            ->from(route('admin.site.items.index', SiteSection::Faq))
            ->patch(route('admin.site.items.toggle', $item))
            ->assertRedirect(route('admin.site.items.index', SiteSection::Faq));

        $this->assertFalse($item->fresh()->is_published);

        $this->actingAs($admin)->patch(route('admin.site.items.toggle', $item));

        $this->assertTrue($item->fresh()->is_published);
    }

    public function test_admin_can_move_items_up_and_down(): void
    {
        $admin = User::factory()->admin()->create();
        $first = SiteItem::factory()->inSection(SiteSection::Faq)->create(['sort_order' => 1]);
        $second = SiteItem::factory()->inSection(SiteSection::Faq)->create(['sort_order' => 1]);
        $third = SiteItem::factory()->inSection(SiteSection::Faq)->create(['sort_order' => 2]);

        $this->actingAs($admin)
            ->patch(route('admin.site.items.move', $third), ['direction' => 'up'])
            ->assertRedirect();

        $this->assertSame([$first->id, $third->id, $second->id], $this->faqOrder());

        $this->actingAs($admin)->patch(route('admin.site.items.move', $first), ['direction' => 'up']);
        $this->assertSame([$first->id, $third->id, $second->id], $this->faqOrder());

        $this->actingAs($admin)->patch(route('admin.site.items.move', $first), ['direction' => 'down']);
        $this->assertSame([$third->id, $first->id, $second->id], $this->faqOrder());

        $this->actingAs($admin)
            ->patch(route('admin.site.items.move', $first), ['direction' => 'sideways'])
            ->assertSessionHasErrors('direction');
    }

    public function test_quick_actions_need_site_content_permission(): void
    {
        $learner = User::factory()->student()->create();
        $item = SiteItem::factory()->inSection(SiteSection::Faq)->create();

        // Non-admins are bounced out of the admin portal before reaching the action.
        $this->actingAs($learner)->patch(route('admin.site.items.toggle', $item))->assertRedirect();
        $this->actingAs($learner)->patch(route('admin.site.items.move', $item), ['direction' => 'up'])->assertRedirect();

        $this->assertTrue($item->fresh()->is_published);
    }

    public function test_site_content_index_groups_sections_by_public_page(): void
    {
        $admin = User::factory()->admin()->create();
        SiteItem::factory()->inSection(SiteSection::Faq)->create();
        SiteItem::factory()->inSection(SiteSection::Faq)->unpublished()->create();

        $this->actingAs($admin)
            ->get(route('admin.site.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Site/Index')
                ->where('sections', fn ($sections) => collect($sections)->contains(
                    fn ($section) => $section['value'] === 'faq'
                        && $section['page'] === 'faq'
                        && $section['count'] === 2
                        && $section['published'] === 1
                        && $section['retired'] === false,
                )));
    }

    /**
     * @return list<int>
     */
    private function faqOrder(): array
    {
        return SiteItem::query()->inSection(SiteSection::Faq)->pluck('id')->all();
    }
}
