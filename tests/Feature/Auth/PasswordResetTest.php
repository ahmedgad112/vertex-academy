<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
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

    public function test_password_can_be_reset_with_the_emailed_code(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $code = $this->requestCode($user);

        $this->post(route('password.store'), [
            'code' => $code,
            'password' => 'NewPassword!23',
            'password_confirmation' => 'NewPassword!23',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword!23', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_a_wrong_code_is_refused_and_codes_lock_after_five_tries(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->requestCode($user);
        $wrong = $code === '111111' ? '222222' : '111111';

        foreach (range(1, 5) as $attempt) {
            $this->post(route('password.store'), ['code' => $wrong, 'password' => 'NewPassword!23', 'password_confirmation' => 'NewPassword!23'])
                ->assertSessionHasErrors(['code' => __('auth.otp.invalid')]);
        }

        $this->post(route('password.store'), ['code' => $code, 'password' => 'NewPassword!23', 'password_confirmation' => 'NewPassword!23'])
            ->assertSessionHasErrors(['code' => __('auth.otp.too_many_attempts')]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_codes_expire_after_ten_minutes(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $code = $this->requestCode($user);

        $this->travel(11)->minutes();

        $this->post(route('password.store'), ['code' => $code, 'password' => 'NewPassword!23', 'password_confirmation' => 'NewPassword!23'])
            ->assertSessionHasErrors('code');
    }

    public function test_the_code_screen_needs_an_email_first(): void
    {
        $this->get(route('password.code'))->assertRedirect(route('password.request'));
    }
}
