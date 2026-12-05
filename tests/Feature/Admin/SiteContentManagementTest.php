<?php

namespace Tests\Feature\Admin;

use App\Enums\SiteSection;
use App\Models\SiteContent;
use App\Models\SiteItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteContentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_the_site_content_overview(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.site.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Site/Index')
                ->has('sections', count(SiteSection::cases())));
    }

    public function test_admin_can_add_an_advisory_member_with_a_photo(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::AdvisoryBoard), [
                'title_en' => 'Dr. Example',
                'title_ar' => 'د. مثال',
                'subtitle_en' => 'Cairo University',
                'image' => UploadedFile::fake()->image('member.jpg', 300, 300),
                'is_published' => true,
            ])
            ->assertRedirect(route('admin.site.items.index', SiteSection::AdvisoryBoard));

        $item = SiteItem::query()->where('title_en', 'Dr. Example')->firstOrFail();

        $this->assertSame(SiteSection::AdvisoryBoard, $item->section);
        $this->assertNotNull($item->image_path);
        Storage::disk(SiteItem::UPLOAD_DISK)->assertExists($item->image_path);
    }

    public function test_admin_can_replace_and_remove_an_item_image(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();
        $item = SiteItem::factory()->inSection(SiteSection::Partners)->create([
            'image_path' => UploadedFile::fake()->image('old.png')->store('site', SiteItem::UPLOAD_DISK),
        ]);
        $oldPath = $item->image_path;

        $this->actingAs($admin)
            ->put(route('admin.site.items.update', $item), [
                'title_en' => 'Partner',
                'image' => UploadedFile::fake()->image('new.png'),
                'is_published' => true,
            ])
            ->assertRedirect();

        $item->refresh();
        Storage::disk(SiteItem::UPLOAD_DISK)->assertMissing($oldPath);
        Storage::disk(SiteItem::UPLOAD_DISK)->assertExists($item->image_path);

        $this->actingAs($admin)
            ->put(route('admin.site.items.update', $item), [
                'title_en' => 'Partner',
                'remove_image' => true,
                'is_published' => true,
            ])
            ->assertRedirect();

        $this->assertNull($item->refresh()->image_path);
    }

    public function test_child_items_require_a_parent_from_the_right_section(): void
    {
        $admin = User::factory()->admin()->create();
        $wrongParent = SiteItem::factory()->inSection(SiteSection::News)->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::ProgramWaves), [
                'title_en' => 'Wave 4',
                'parent_id' => $wrongParent->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $program = SiteItem::factory()->inSection(SiteSection::CertificationPrograms)->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::ProgramWaves), [
                'title_en' => 'Wave 4',
                'parent_id' => $program->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('site_items', ['title_en' => 'Wave 4', 'parent_id' => $program->id]);
    }

    public function test_an_item_needs_a_title_in_at_least_one_language(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::News), ['body_en' => 'No title'])
            ->assertSessionHasErrors('title_en');
    }

    public function test_admin_can_delete_an_item_and_its_image(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();
        $path = UploadedFile::fake()->image('logo.png')->store('site', SiteItem::UPLOAD_DISK);
        $item = SiteItem::factory()->inSection(SiteSection::Partners)->create(['image_path' => $path]);

        $this->actingAs($admin)
            ->delete(route('admin.site.items.destroy', $item))
            ->assertRedirect(route('admin.site.items.index', SiteSection::Partners));

        $this->assertModelMissing($item);
        Storage::disk(SiteItem::UPLOAD_DISK)->assertMissing($path);
    }

    public function test_admin_can_update_page_texts_in_both_languages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.site.texts.update'), [
                'texts' => [
                    'hero__title_a' => ['en' => 'New headline', 'ar' => 'عنوان جديد'],
                ],
            ])
            ->assertRedirect(route('admin.site.texts.edit'));

        $this->assertDatabaseHas('site_contents', [
            'key' => 'hero.title_a',
            'value_en' => 'New headline',
            'value_ar' => 'عنوان جديد',
        ]);
        $this->assertSame(1, SiteContent::query()->count());
    }

    public function test_admin_can_upload_a_video_for_a_leader(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::Leadership), [
                'title_en' => 'Dr. Video Leader',
                'video_file' => UploadedFile::fake()->create('message.mp4', 2048, 'video/mp4'),
                'is_published' => true,
            ])
            ->assertRedirect(route('admin.site.items.index', SiteSection::Leadership));

        $item = SiteItem::query()->where('title_en', 'Dr. Video Leader')->firstOrFail();

        $this->assertNotNull($item->video_path);
        Storage::disk(SiteItem::UPLOAD_DISK)->assertExists($item->video_path);
        $this->assertStringEndsWith('.mp4', $item->video_path);
    }

    public function test_replacing_and_removing_a_video_file_cleans_up_storage(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();
        $item = SiteItem::factory()->inSection(SiteSection::Leadership)->create([
            'video_path' => UploadedFile::fake()->create('old.mp4', 100, 'video/mp4')->store('site', SiteItem::UPLOAD_DISK),
        ]);
        $oldPath = $item->video_path;

        $this->actingAs($admin)
            ->put(route('admin.site.items.update', $item), [
                'title_en' => $item->title_en,
                'video_file' => UploadedFile::fake()->create('new.webm', 100, 'video/webm'),
                'is_published' => true,
            ])
            ->assertRedirect();

        $item->refresh();
        Storage::disk(SiteItem::UPLOAD_DISK)->assertMissing($oldPath);
        Storage::disk(SiteItem::UPLOAD_DISK)->assertExists($item->video_path);

        $this->actingAs($admin)
            ->put(route('admin.site.items.update', $item), [
                'title_en' => $item->title_en,
                'remove_video_file' => true,
                'is_published' => true,
            ])
            ->assertRedirect();

        $this->assertNull($item->refresh()->video_path);
    }

    public function test_video_upload_must_be_a_video_file(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::Leadership), [
                'title_en' => 'Not a video',
                'video_file' => UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf'),
            ])
            ->assertSessionHasErrors('video_file');
    }

    public function test_sections_without_a_video_field_reject_video_uploads(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.site.items.store', SiteSection::Partners), [
                'title_en' => 'Partner with video',
                'video_file' => UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
            ])
            ->assertSessionHasErrors('video_file');

        $this->assertDatabaseMissing('site_items', ['title_en' => 'Partner with video']);
    }

    public function test_deleting_an_item_also_removes_its_video_file(): void
    {
        Storage::fake(SiteItem::UPLOAD_DISK);
        $admin = User::factory()->admin()->create();
        $path = UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4')->store('site', SiteItem::UPLOAD_DISK);
        $item = SiteItem::factory()->inSection(SiteSection::Leadership)->create(['video_path' => $path]);

        $this->actingAs($admin)->delete(route('admin.site.items.destroy', $item));

        Storage::disk(SiteItem::UPLOAD_DISK)->assertMissing($path);
    }

    public function test_non_admins_cannot_manage_site_content(): void
    {
        $student = User::factory()->create();
        $item = SiteItem::factory()->create();

        $this->actingAs($student)->get(route('admin.site.index'))->assertRedirect();
        $this->actingAs($student)->put(route('admin.site.texts.update'), ['texts' => []])->assertRedirect();
        $this->actingAs($student)->delete(route('admin.site.items.destroy', $item))->assertRedirect();
        $this->assertModelExists($item);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.site.index'))->assertRedirect(route('admin.login'));
    }
}
