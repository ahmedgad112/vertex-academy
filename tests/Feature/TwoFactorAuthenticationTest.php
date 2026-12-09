<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TwoFactorAuthenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function authenticator(): TwoFactorAuthenticator
    {
        return app(TwoFactorAuthenticator::class);
    }

    private function currentCode(string $secret): string
    {
        return $this->authenticator()->codeAt($secret, intdiv(time(), TwoFactorAuthenticator::PERIOD));
    }

    private function userWithTwoFactor(): User
    {
        $authenticator = $this->authenticator();

        return User::factory()->student()->create([
            'two_factor_secret' => $authenticator->generateSecret(),
            'two_factor_recovery_codes' => ['AAAAA-BBBBB', 'CCCCC-DDDDD'],
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_codes_match_the_rfc_6238_reference_values(): void
    {
        // RFC 6238 SHA-1 test secret "12345678901234567890", T = 59s and T = 1111111109s.
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', $this->authenticator()->codeAt($secret, intdiv(59, 30)));
        $this->assertSame('081804', $this->authenticator()->codeAt($secret, intdiv(1111111109, 30)));
    }

    public function test_a_user_turns_on_two_factor_with_their_password_and_an_app_code(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)->post(route('two-factor.enable'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->actingAs($user)->post(route('two-factor.enable'), ['password' => 'password'])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasTwoFactorEnabled());
        $this->assertNotSame($user->two_factor_secret, $user->getRawOriginal('two_factor_secret'), 'The secret is stored encrypted.');

        $this->actingAs($user)->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');

        $this->actingAs($user)->post(route('two-factor.confirm'), ['code' => $this->currentCode($user->two_factor_secret)])
            ->assertSessionHas('recovery_codes', fn (array $codes): bool => count($codes) === TwoFactorAuthenticator::RECOVERY_CODES);

        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_sign_in_asks_for_the_app_code_after_the_password(): void
    {
        $user = $this->userWithTwoFactor();

        $this->post(route('student.login'), ['login' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->get(route('two-factor.login'))->assertOk()->assertInertia(fn ($page) => $page->component('Auth/TwoFactorChallenge'));

        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('two-factor.login.store'), ['code' => $this->currentCode($user->two_factor_secret)])
            ->assertRedirect(route('student.dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_app_code_cannot_be_used_twice(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $this->currentCode($user->two_factor_secret);

        $this->assertTrue($this->authenticator()->verify($user, $user->two_factor_secret, $code));
        $this->assertFalse($this->authenticator()->verify($user, $user->two_factor_secret, $code));
    }

    public function test_a_recovery_code_signs_in_once(): void
    {
        $user = $this->userWithTwoFactor();

        $this->post(route('student.login'), ['login' => $user->email, 'password' => 'password']);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'aaaaa-bbbbb'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(['CCCCC-DDDDD'], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_too_many_wrong_codes_send_the_user_back_to_sign_in(): void
    {
        $user = $this->userWithTwoFactor();
        $this->post(route('student.login'), ['login' => $user->email, 'password' => 'password']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('two-factor.login.store'), ['code' => '000000']);
        }

        $this->post(route('two-factor.login.store'), ['code' => $this->currentCode($user->two_factor_secret)])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_challenge_expires(): void
    {
        $user = $this->userWithTwoFactor();
        $this->post(route('student.login'), ['login' => $user->email, 'password' => 'password']);

        $this->travel(11)->minutes();

        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_the_challenge_screen_needs_a_password_step_first(): void
    {
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_a_user_turns_two_factor_off_with_their_password(): void
    {
        $user = $this->userWithTwoFactor();

        $this->actingAs($user)->delete(route('two-factor.disable'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->actingAs($user)->delete(route('two-factor.disable'), ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_the_secret_is_never_shared_once_two_factor_is_on(): void
    {
        $user = $this->userWithTwoFactor();

        $this->actingAs($user)->get(route('student.profile.edit'))
            ->assertInertia(fn ($page) => $page
                ->where('twoFactor.enabled', true)
                ->where('twoFactor.secret', null)
                ->missing('auth.user.two_factor_secret'));
    }
}
