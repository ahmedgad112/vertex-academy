<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\MailLog;
use App\Models\User;
use App\Notifications\AdminMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteMessagesAndLogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_send_a_message_from_the_contact_page(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Mona Salem',
            'email' => 'Mona@Example.com',
            'message' => 'I would like to know about the ISO course.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contact_messages', ['name' => 'Mona Salem', 'email' => 'mona@example.com', 'read_at' => null]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'contact_message_received']);
    }

    public function test_the_contact_form_ignores_bots_and_checks_fields(): void
    {
        $this->post(route('contact.store'), ['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Buy now please', 'website' => 'spam.example'])
            ->assertRedirect();
        $this->assertDatabaseCount('contact_messages', 0);

        $this->post(route('contact.store'), ['name' => '', 'email' => 'not-an-email', 'message' => ''])
            ->assertSessionHasErrors(['name', 'email', 'message']);
    }

    public function test_admins_read_reply_to_and_delete_messages(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $message = ContactMessage::factory()->create(['name' => 'Omar', 'email' => 'omar@example.com']);

        $this->actingAs($admin)->get(route('admin.messages.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Messages/Index')
                ->where('unread', 1)
                ->where('messages.data.0.name', 'Omar'));

        $this->actingAs($admin)->patch(route('admin.messages.read', $message))->assertRedirect();
        $this->assertNotNull($message->fresh()->read_at);

        $this->actingAs($admin)->post(route('admin.messages.reply', $message), [
            'subject' => 'About the ISO course',
            'body' => 'The next group starts in January.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Notification::assertSentOnDemand(AdminMessage::class, fn (AdminMessage $notification, array $channels, object $notifiable) => $notifiable->routes['mail'] === ['omar@example.com' => 'Omar']
            && $notification->subject === 'About the ISO course');
        $this->assertSame($admin->id, $message->fresh()->replied_by);

        $this->actingAs($admin)->delete(route('admin.messages.destroy', $message))->assertRedirect();
        $this->assertModelMissing($message);
    }

    public function test_learners_cannot_open_the_inbox_or_the_email_log(): void
    {
        $learner = User::factory()->learner()->create();

        $this->actingAs($learner)->get(route('admin.messages.index'))->assertRedirect();
        $this->actingAs($learner)->get(route('admin.mail-log.index'))->assertRedirect();
    }

    public function test_every_email_the_site_sends_is_logged_without_its_body(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create(['email' => 'aya@example.com']);

        $learner->notify(new AdminMessage('Secret code inside', 'Your code is 123456'));

        $log = MailLog::query()->firstOrFail();
        $this->assertSame('aya@example.com', $log->to_email);
        $this->assertSame('Secret code inside', $log->subject);
        $this->assertSame('AdminMessage', $log->type);
        $this->assertSame(MailLog::SENT, $log->status);

        $this->actingAs($admin)->get(route('admin.mail-log.index', ['search' => 'aya']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MailLog/Index')
                ->where('logs.data.0.to_email', 'aya@example.com')
                ->where('stats.total', 1));
    }

    public function test_sign_ins_failed_attempts_and_sign_outs_are_in_the_activity_log(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@example.com']);

        $this->post('/admin/login', ['login' => 'boss@example.com', 'password' => 'wrong-password']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'sign_in_failed', 'target_key' => (string) $admin->id, 'user_id' => null]);

        $this->post('/admin/login', ['login' => 'boss@example.com', 'password' => 'password']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'signed_in', 'user_id' => $admin->id]);

        $this->post(route('logout'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'signed_out', 'user_id' => $admin->id]);
    }

    public function test_the_activity_log_can_be_filtered_by_type_and_search(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Head Admin']);
        ActivityLog::factory()->create(['user_id' => $admin->id, 'action' => 'signed_in', 'target_label' => 'Head Admin']);
        ActivityLog::factory()->create(['user_id' => $admin->id, 'action' => 'course_created', 'target_label' => 'ISO 15189']);

        $this->actingAs($admin)->get(route('admin.activity-logs.index', ['group' => 'security']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'signed_in')
                ->where('logs.data.0.group', 'security'));

        $this->actingAs($admin)->get(route('admin.activity-logs.index', ['search' => 'ISO']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.action', 'course_created'));
    }

    public function test_profile_changes_record_which_fields_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();

        $this->actingAs($admin);
        $learner->update(['name' => 'New Name']);

        $log = ActivityLog::query()->where('action', 'user_updated')->latest('id')->firstOrFail();
        $this->assertSame(['name'], $log->properties['fields']);
    }
}
