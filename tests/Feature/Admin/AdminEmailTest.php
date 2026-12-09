<?php

namespace Tests\Feature\Admin;

use App\Models\AdminEmail;
use App\Models\AdminEmailRecipient;
use App\Models\Course;
use App\Models\EmailTemplate;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\AdminMessage;
use App\Support\AdminEmailSender;
use App\Support\EmailTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        Notification::fake();
    }

    public function test_admins_see_the_email_page_with_group_counts(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->learner()->count(2)->create();
        User::factory()->learner()->create(['is_active' => false]);

        $this->actingAs($admin)->get(route('admin.emails.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Emails/Index')
            ->where('groupCounts.learners', 2)
            ->where('groupCounts.admins', 1));
    }

    public function test_an_email_goes_to_hand_picked_users_and_is_logged(): void
    {
        $admin = User::factory()->admin()->create();
        $picked = User::factory()->learner()->create();
        $other = User::factory()->learner()->create();

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [$picked->id],
            'subject' => 'Course update',
            'body' => "First paragraph.\n\nSecond paragraph.",
        ])->assertRedirect(route('admin.emails.index'));

        Notification::assertSentTo($picked, AdminMessage::class, fn (AdminMessage $message) => $message->subject === 'Course update');
        Notification::assertNotSentTo($other, AdminMessage::class);

        $this->assertDatabaseHas('admin_emails', ['subject' => 'Course update', 'recipient_count' => 1, 'sent_count' => 1, 'sender_id' => $admin->id]);
        $this->assertNotNull(AdminEmail::query()->first()->finished_at);
    }

    public function test_a_group_email_reaches_only_active_users_of_that_role(): void
    {
        $admin = User::factory()->admin()->create();
        $instructor = User::factory()->instructor()->create();
        $inactive = User::factory()->instructor()->create(['is_active' => false]);
        $learner = User::factory()->learner()->create();

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'instructors',
            'subject' => 'Staff meeting',
            'body' => 'See you on Monday.',
        ])->assertRedirect();

        Notification::assertSentTo($instructor, AdminMessage::class);
        Notification::assertNotSentTo($inactive, AdminMessage::class);
        Notification::assertNotSentTo($learner, AdminMessage::class);
    }

    public function test_picking_nobody_is_refused(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [],
            'subject' => 'Hello',
            'body' => 'Text',
        ])->assertSessionHasErrors('user_ids');

        $this->assertDatabaseCount('admin_emails', 0);
    }

    public function test_recipient_search_finds_users_by_name_or_email(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->learner()->create(['name' => 'Mona Salem', 'email' => 'mona@example.com']);
        User::factory()->learner()->create(['name' => 'Omar Adel', 'email' => 'omar@example.com']);

        $this->actingAs($admin)->getJson(route('admin.emails.recipients', ['search' => 'mona']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('users.0.email', 'mona@example.com');
    }

    public function test_recipients_can_be_filtered_by_role_and_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $enrolled = User::factory()->learner()->create();
        Enrollment::factory()->create(['user_id' => $enrolled->id, 'course_id' => $course->id]);
        User::factory()->learner()->create();
        User::factory()->instructor()->count(2)->create();

        $this->actingAs($admin)->getJson(route('admin.emails.recipients', ['role' => 'instructor']))
            ->assertJsonPath('total', User::query()->where('role', 'instructor')->where('is_active', true)->count())
            ->assertJsonMissing(['role' => 'learner']);

        $this->actingAs($admin)->getJson(route('admin.emails.recipients', ['course_id' => $course->id]))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('users.0.id', $enrolled->id);
    }

    public function test_learners_cannot_open_the_email_page(): void
    {
        $learner = User::factory()->learner()->create();

        $this->actingAs($learner)->get(route('admin.emails.index'))->assertRedirect();
        $this->actingAs($learner)->post(route('admin.emails.store'), ['audience' => 'everyone', 'subject' => 'x', 'body' => 'y'])->assertRedirect();

        $this->assertDatabaseCount('admin_emails', 0);
        Notification::assertNothingSent();
    }

    public function test_placeholders_are_filled_in_for_each_recipient(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create(['name' => 'Mona Salem', 'email' => 'mona@example.com']);

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [$learner->id],
            'subject' => 'Hi {name}',
            'body' => 'Your email is {email}.

Sign in: {login_url}',
        ])->assertRedirect();

        Notification::assertSentTo($learner, AdminMessage::class, fn (AdminMessage $message) => $message->subject === 'Hi Mona Salem'
            && str_contains($message->body, 'Your email is mona@example.com.')
            && str_contains($message->body, route('student.login')));

        $this->assertDatabaseHas('admin_emails', ['subject' => 'Hi {name}', 'resets_passwords' => false]);
    }

    public function test_the_login_details_template_sends_the_password_the_admin_set(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();
        $learner->forceFill(['password' => 'Chosen-Pass-123'])->save();
        $learner->rememberAdminPassword('Chosen-Pass-123');
        $withoutSavedPassword = User::factory()->learner()->create();
        $template = collect(EmailTemplates::builtIn())->firstWhere('key', 'login_details')['en'];

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [$learner->id, $withoutSavedPassword->id],
            'subject' => $template['subject'],
            'body' => $template['body'],
        ])->assertRedirect();

        Notification::assertSentTo($learner, AdminMessage::class, fn (AdminMessage $message) => str_contains($message->body, 'Password: Chosen-Pass-123'));
        Notification::assertNotSentTo($withoutSavedPassword, AdminMessage::class);

        $this->assertTrue(Hash::check('Chosen-Pass-123', $learner->fresh()->password));
        $email = AdminEmail::query()->firstOrFail();
        $this->assertSame(1, $email->sent_count);
        $this->assertSame(1, $email->failed_count);
        $this->assertStringContainsString('{password}', $email->body);
        $this->assertDatabaseHas('admin_email_recipients', ['user_id' => $withoutSavedPassword->id, 'status' => AdminEmailRecipient::SKIPPED]);
    }

    public function test_missing_passwords_can_be_generated_saved_and_sent_when_the_admin_agrees(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();
        $template = collect(EmailTemplates::builtIn())->firstWhere('key', 'login_details')['en'];

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [$learner->id],
            'generate_missing' => true,
            'subject' => $template['subject'],
            'body' => $template['body'],
        ])->assertRedirect();

        $sentPassword = null;
        Notification::assertSentTo($learner, AdminMessage::class, function (AdminMessage $message) use (&$sentPassword): bool {
            preg_match('/Password: (\S+)/', $message->body, $matches);
            $sentPassword = $matches[1] ?? null;

            return $sentPassword !== null;
        });

        $learner->refresh();
        $this->assertTrue(Hash::check($sentPassword, $learner->password));
        $this->assertSame($sentPassword, $learner->admin_password);
        $this->assertSame(1, AdminEmail::query()->firstOrFail()->sent_count);
    }

    public function test_the_password_in_the_email_really_signs_the_user_in(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->admin()->create(['email' => 'target.admin@example.com']);
        $template = collect(EmailTemplates::builtIn())->firstWhere('key', 'login_details')['en'];

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [$target->id],
            'generate_missing' => true,
            'subject' => $template['subject'],
            'body' => $template['body'],
        ])->assertRedirect();

        $emailed = null;
        Notification::assertSentTo($target, AdminMessage::class, function (AdminMessage $message) use (&$emailed): bool {
            preg_match('/Password: (\S+)/', $message->body, $matches);
            $emailed = $matches[1] ?? null;

            return true;
        });

        auth()->logout();

        $this->post('/admin/login', ['login' => 'target.admin@example.com', 'password' => $emailed])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertAuthenticatedAs($target->fresh());
    }

    public function test_generated_passwords_are_free_of_look_alike_characters(): void
    {
        for ($index = 0; $index < 200; $index++) {
            $this->assertMatchesRegularExpression('/^[A-HJ-NP-Za-km-z2-9]{12}$/', AdminEmailSender::makePassword());
        }
    }

    public function test_recipients_can_be_limited_to_people_without_a_saved_password(): void
    {
        $admin = User::factory()->admin()->create();
        $withPassword = User::factory()->learner()->create();
        $withPassword->rememberAdminPassword('Saved-Pass-123');
        $without = User::factory()->learner()->create();

        $this->actingAs($admin)->getJson(route('admin.emails.recipients', ['no_password' => 1, 'role' => 'learner']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('users.0.id', $without->id);

        $this->actingAs($admin)->get(route('admin.emails.index'))
            ->assertInertia(fn (Assert $page) => $page->where('noPasswordCount', 2));
    }

    public function test_every_password_change_is_kept_so_it_can_be_emailed(): void
    {
        $learner = User::factory()->learner()->create();
        $this->assertNull($learner->fresh()->admin_password);

        $learner->update(['password' => 'Own-New-Pass-456']);

        $this->assertSame('Own-New-Pass-456', $learner->fresh()->admin_password);
        $this->assertTrue(Hash::check('Own-New-Pass-456', $learner->fresh()->password));
    }

    public function test_a_user_changing_their_own_password_from_the_profile_is_kept_too(): void
    {
        $user = User::factory()->admin()->create(['password' => 'Old-Pass-123']);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'Old-Pass-123',
            'password' => 'Brand-New-Pass-789',
            'password_confirmation' => 'Brand-New-Pass-789',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Brand-New-Pass-789', $user->fresh()->admin_password);
        $this->assertTrue(Hash::check('Brand-New-Pass-789', $user->fresh()->password));
    }

    public function test_admins_saving_a_user_password_keep_it_for_the_login_template(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();

        $this->actingAs($admin)->getJson(route('admin.emails.recipients', ['search' => $learner->email]))
            ->assertJsonPath('users.0.has_password', false);

        $learner->rememberAdminPassword('Chosen-Pass-123');

        $this->actingAs($admin)->getJson(route('admin.emails.recipients', ['search' => $learner->email]))
            ->assertJsonPath('users.0.has_password', true);
    }

    public function test_each_sent_email_lists_who_it_went_to(): void
    {
        $admin = User::factory()->admin()->create();
        $first = User::factory()->learner()->create(['name' => 'Aya']);
        $second = User::factory()->learner()->create(['name' => 'Badr']);

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [$first->id, $second->id],
            'subject' => 'News',
            'body' => 'Hello.',
        ]);

        $email = AdminEmail::query()->firstOrFail();

        $this->actingAs($admin)->getJson(route('admin.emails.sent-to', $email))
            ->assertOk()
            ->assertJsonCount(2, 'recipients')
            ->assertJsonPath('recipients.0.name', 'Aya')
            ->assertJsonPath('recipients.0.status', 'sent');

        $this->assertDatabaseHas('activity_logs', ['action' => 'email_sent', 'target_key' => (string) $email->id]);
    }

    public function test_emails_without_the_password_placeholder_keep_passwords(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();

        $this->actingAs($admin)->post(route('admin.emails.store'), [
            'audience' => 'selected',
            'user_ids' => [$learner->id],
            'subject' => 'News',
            'body' => 'Hello there.',
        ]);

        $this->assertTrue(Hash::check('password', $learner->fresh()->password));
    }

    public function test_sent_emails_can_be_deleted_one_by_one_or_all_at_once(): void
    {
        $admin = User::factory()->admin()->create();
        [$first, $second] = AdminEmail::factory()->count(2)->create(['sender_id' => $admin->id]);
        AdminEmail::factory()->create(['sender_id' => $admin->id]);

        $this->actingAs($admin)->delete(route('admin.emails.destroy', $first))->assertRedirect();
        $this->assertModelMissing($first);
        $this->assertDatabaseCount('admin_emails', 2);

        $this->actingAs($admin)->delete(route('admin.emails.clear'))->assertRedirect();
        $this->assertDatabaseCount('admin_emails', 0);
    }

    public function test_admins_can_save_and_delete_their_own_templates(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.emails.templates.store'), [
            'name' => 'Exam reminder',
            'subject' => 'Exam on Sunday',
            'body' => 'Dear {name}, the exam is on Sunday.',
        ])->assertRedirect();

        $template = EmailTemplate::query()->firstOrFail();
        $this->assertSame($admin->id, $template->created_by);

        $this->actingAs($admin)->get(route('admin.emails.index'))->assertInertia(fn (Assert $page) => $page
            ->where('savedTemplates.0.name', 'Exam reminder')
            ->has('templates', count(EmailTemplates::builtIn())));

        $this->actingAs($admin)->delete(route('admin.emails.templates.destroy', $template))->assertRedirect();
        $this->assertModelMissing($template);
    }
}
