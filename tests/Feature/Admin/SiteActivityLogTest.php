<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\SiteSection;
use App\Models\ActivityLog;
use App\Models\SiteItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_text_updates_and_item_mutations_are_logged_and_shown_on_activity_logs_page(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);

        $admin = User::factory()->admin()->create([
            'name' => 'Site Editor',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.site.texts.update'), [
                'texts' => [
                    'hero__title_a' => ['en' => 'Logged headline', 'ar' => 'عنوان مسجّل'],
                ],
            ])
            ->assertRedirect(route('admin.site.texts.edit'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteTextsUpdated->value,
            'target_type' => 'texts',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::News), [
                'title_en' => 'Logged news',
                'title_ar' => 'خبر مسجّل',
                'image' => UploadedFile::fake()->image('news.jpg', 200, 200),
                'is_published' => true,
            ])
            ->assertRedirect(route('admin.site.items.index', SiteSection::News));

        $item = SiteItem::query()->where('title_en', 'Logged news')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteItemCreated->value,
            'target_key' => SiteSection::News->value,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteItemImageUploaded->value,
            'target_key' => SiteSection::News->value,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.site.items.update', $item), [
                'title_en' => 'Logged news updated',
                'title_ar' => 'خبر محدّث',
                'is_published' => true,
                'remove_image' => true,
            ])
            ->assertRedirect(route('admin.site.items.index', SiteSection::News));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteItemUpdated->value,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteItemImageRemoved->value,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.site.items.destroy', $item))
            ->assertRedirect(route('admin.site.items.index', SiteSection::News));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteItemDeleted->value,
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/ActivityLogs/Index')
                ->has('logs.data', 6)
                ->where('logs.data.0.actor', 'Site Editor')
                ->where('logs.data.0.action', ActivityAction::SiteItemDeleted->value)
                ->where('logs.data.0.action_label', 'حذف عنصر من قسم')
                ->where('logs.data.0.target_key', SiteSection::News->value)
                ->where('logs.data.0.ip_address', '127.0.0.1')
                ->has('logs.data.0.created_at_human'));

        $this->actingAs($admin)
            ->get(route('admin.site.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Site/Index')
                ->missing('activityLogs'));

        $this->assertSame(6, ActivityLog::query()->where('user_id', $admin->id)->count());
    }
}
