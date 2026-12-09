<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
    }

    private function requestCode(User $user): string
    {
        $code = null;

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect(route('password.code'));

        Notification::assertSentTo($user, PasswordResetCode::class, function (PasswordResetCode $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });

        return $code;
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        $this->get('/forgot-password')->assertOk();
    }

    public function test_a_six_digit_code_is_emailed_to_the_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $code = $this->requestCode($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('password_reset_tokens', ['token' => $code]);
    }

    public function test_unknown_emails_get_the_same_answer_without_revealing_anything(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertRedirect(route('password.code'))
            ->assertSessionHas('status', __('auth.otp.sent', ['email' => 'nobody@example.com']));

        $this->get(route('password.code'))->assertOk();
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_the_right_code_opens_the_new_password_screen_and_resets_the_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $code = $this->requestCode($user);

        $this->post(route('password.verify'), ['code' => $code])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('password.reset'));

        $this->assertDatabaseCount('password_reset_tokens', 0);

        $this->get(route('password.reset'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ResetPassword')
            ->where('email', $user->email));

        $this->post(route('password.store'), [
            'password' => 'NewPassword!23',
            'password_confirmation' => 'NewPassword!23',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword!23', $user->fresh()->password));
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    }

    public function test_the_new_password_screen_is_closed_until_the_code_is_confirmed(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->requestCode($user);

        $this->get(route('password.reset'))->assertRedirect(route('password.request'));

        $this->post(route('password.store'), ['password' => 'NewPassword!23', 'password_confirmation' => 'NewPassword!23'])
            ->assertRedirect(route('password.request'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_a_confirmed_code_only_keeps_the_new_password_screen_open_for_ten_minutes(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        $this->post(route('password.verify'), ['code' => $code])->assertRedirect(route('password.reset'));

        $this->travel(11)->minutes();

        $this->post(route('password.store'), ['password' => 'NewPassword!23', 'password_confirmation' => 'NewPassword!23'])
            ->assertRedirect(route('password.request'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_three_wrong_codes_cancel_the_code_and_lock_the_check(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->requestCode($user);
        $wrong = $code === '111111' ? '222222' : '111111';

        $this->post(route('password.verify'), ['code' => $wrong])
            ->assertSessionHasErrors(['code' => __('auth.otp.invalid').' '.trans_choice('auth.otp.attempts_left', 2, ['count' => 2])]);

        $this->post(route('password.verify'), ['code' => $wrong])
            ->assertSessionHasErrors(['code' => __('auth.otp.invalid').' '.trans_choice('auth.otp.attempts_left', 1, ['count' => 1])]);

        $this->post(route('password.verify'), ['code' => $wrong])
            ->assertSessionHasErrors(['code' => __('auth.otp.too_many_attempts')]);

        $this->assertDatabaseCount('password_reset_tokens', 0);

        $this->post(route('password.verify'), ['code' => $code])
            ->assertSessionHasErrors(['code' => __('auth.otp.too_many_attempts')]);

        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
    }

    public function test_codes_expire_after_ten_minutes(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        $this->travel(11)->minutes();

        $this->post(route('password.verify'), ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_the_code_screen_needs_an_email_first(): void
    {
        $this->get(route('password.code'))->assertRedirect(route('password.request'));
    }
}
