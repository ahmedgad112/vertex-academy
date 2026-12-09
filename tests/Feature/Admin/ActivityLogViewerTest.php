<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_activity_logs_page(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Viewer']);

        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteTextsUpdated,
            'target_type' => 'texts',
            'target_key' => 'site_texts',
            'target_label' => 'Page texts',
            'ip_address' => '203.0.113.10',
            'created_at' => now()->setTimezone(config('app.timezone'))->setTime(14, 30, 45),
        ]);

        $expectedTime = now()
            ->setTimezone(config('app.timezone'))
            ->setTime(14, 30, 45)
            ->format('Y-m-d H:i:s');

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/ActivityLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.actor', 'Admin Viewer')
                ->where('logs.data.0.action', ActivityAction::SiteTextsUpdated->value)
                ->where('logs.data.0.action_label', ActivityAction::SiteTextsUpdated->label())
                ->where('logs.data.0.created_at_human', $expectedTime)
                ->where('logs.data.0.ip_address', '203.0.113.10'));
    }

    public function test_activity_logs_show_unknown_ip_when_missing(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'No IP Admin']);

        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'action' => ActivityAction::SiteTextsUpdated,
            'ip_address' => null,
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/ActivityLogs/Index')
                ->where('logs.data.0.actor', 'No IP Admin')
                ->where('logs.data.0.ip_address', 'Unknown'));
    }

    public function test_guests_cannot_open_activity_logs(): void
    {
        $this->get(route('admin.activity-logs.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_students_cannot_open_activity_logs(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('admin.activity-logs.index'))
            ->assertRedirect();
    }
}
