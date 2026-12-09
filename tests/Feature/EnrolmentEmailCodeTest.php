<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Support\EnrolmentEmailCodes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EnrolmentEmailCodeTest extends TestCase
{
    use RefreshDatabase;

    private function sendCode(string $email = 'new@example.com'): string
    {
        Notification::fake();

        $this->postJson(route('register.email-code.send'), ['email' => $email])->assertOk();

        $code = null;
        Notification::assertSentTo(new AnonymousNotifiable, EmailVerificationCode::class, function (EmailVerificationCode $notification, array $channels, AnonymousNotifiable $notifiable) use (&$code, $email): bool {
            $code = $notification->code;

            return $notifiable->routes['mail'] === $email;
        });

        return $code;
    }

    public function test_a_code_is_emailed_to_a_new_address(): void
    {
        $code = $this->sendCode();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
    }

    public function test_the_right_code_confirms_the_email_for_the_session(): void
    {
        $code = $this->sendCode();

        $this->postJson(route('register.email-code.verify'), ['email' => 'NEW@example.com', 'code' => $code])
            ->assertOk()
            ->assertJson(['email' => 'new@example.com']);

        $this->assertSame('new@example.com', EnrolmentEmailCodes::verifiedEmail(session()->driver()));
    }

    public function test_three_wrong_codes_cancel_the_code(): void
    {
        $code = $this->sendCode();
        $wrong = $code === '111111' ? '222222' : '111111';

        $this->postJson(route('register.email-code.verify'), ['email' => 'new@example.com', 'code' => $wrong])
            ->assertJsonValidationErrors(['code' => trans_choice('auth.otp.attempts_left', 2, ['count' => 2])]);
        $this->postJson(route('register.email-code.verify'), ['email' => 'new@example.com', 'code' => $wrong])
            ->assertJsonValidationErrors(['code' => trans_choice('auth.otp.attempts_left', 1, ['count' => 1])]);
        $this->postJson(route('register.email-code.verify'), ['email' => 'new@example.com', 'code' => $wrong])
            ->assertJsonValidationErrors(['code' => __('auth.enrol.code.cancelled')]);

        $this->postJson(route('register.email-code.verify'), ['email' => 'new@example.com', 'code' => $code])
            ->assertJsonValidationErrors(['code' => __('auth.enrol.code.cancelled')]);
        $this->assertNull(EnrolmentEmailCodes::verifiedEmail(session()->driver()));
    }

    public function test_codes_expire_after_ten_minutes(): void
    {
        $code = $this->sendCode();

        $this->travel(11)->minutes();

        $this->postJson(route('register.email-code.verify'), ['email' => 'new@example.com', 'code' => $code])
            ->assertJsonValidationErrors(['code' => __('auth.enrol.code.cancelled')]);
    }

    public function test_emails_that_already_have_an_account_get_no_code(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson(route('register.email-code.send'), ['email' => 'taken@example.com'])->assertJsonValidationErrors('email');

        Notification::assertNothingSent();
    }

    public function test_one_email_can_only_request_three_codes_per_fifteen_minutes(): void
    {
        Notification::fake();

        foreach (range(1, 3) as $attempt) {
            $this->postJson(route('register.email-code.send'), ['email' => 'new@example.com'])->assertOk();
        }

        $this->postJson(route('register.email-code.send'), ['email' => 'new@example.com'])->assertJsonValidationErrors('email');
    }
}
