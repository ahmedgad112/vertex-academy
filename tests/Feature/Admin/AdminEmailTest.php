<?php

namespace Tests\Feature\Admin;

use App\Models\AdminEmail;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\AdminMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
