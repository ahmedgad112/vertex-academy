<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Models\User;
use App\Support\GoogleOAuth;
use App\Support\TwoFactorAuthenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function fakeGoogle(array $profile): void
    {
        Http::fake([
            GoogleOAuth::TOKEN_URL => Http::response(['access_token' => 'token-123', 'token_type' => 'Bearer']),
            GoogleOAuth::USERINFO_URL => Http::response([
                'sub' => 'google-1',
                'email' => 'learner@example.com',
                'email_verified' => true,
                'name' => 'Learner',
                ...$profile,
            ]),
        ]);
    }

    private function googleCallback(string $state = 'state-abc'): TestResponse
    {
        return $this->withSession([GoogleAuthController::STATE_KEY => 'state-abc'])
            ->get(route('auth.google.callback', ['code' => 'code-1', 'state' => $state]));
    }

    public function test_the_button_sends_people_to_google_with_a_state(): void
    {
        $response = $this->get(route('auth.google'));

        $response->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth');
        $this->assertStringContainsString('state='.session(GoogleAuthController::STATE_KEY), $response->headers->get('Location'));
    }

    public function test_an_existing_account_signs_in_with_the_same_google_email(): void
    {
        $user = User::factory()->student()->create(['email' => 'learner@example.com']);
        $this->fakeGoogle([]);

        $this->googleCallback()->assertRedirect(route('student.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-1', $user->fresh()->google_id);
    }

    public function test_a_forged_state_is_refused(): void
    {
        User::factory()->student()->create(['email' => 'learner@example.com']);
        $this->fakeGoogle([]);

        $this->googleCallback('forged')->assertRedirect(route('login'));
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_unknown_emails_are_sent_to_the_enrol_form(): void
    {
        $this->fakeGoogle(['email' => 'new@example.com']);

        $this->googleCallback()->assertRedirect(route('register'));
        $this->assertGuest();
        $this->get(route('register'))->assertInertia(fn ($page) => $page
            ->where('prefillEmail', 'new@example.com')
            ->where('verifiedEmail', 'new@example.com'));
    }

    public function test_unverified_google_emails_are_refused(): void
    {
        User::factory()->student()->create(['email' => 'learner@example.com']);
        $this->fakeGoogle(['email_verified' => false]);

        $this->googleCallback()->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_accounts_cannot_sign_in_with_google(): void
    {
        User::factory()->student()->create(['email' => 'learner@example.com', 'is_active' => false]);
        $this->fakeGoogle([]);

        $this->googleCallback()->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_google_sign_in_still_asks_for_the_two_factor_code(): void
    {
        User::factory()->student()->create([
            'email' => 'learner@example.com',
            'two_factor_secret' => app(TwoFactorAuthenticator::class)->generateSecret(),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->fakeGoogle([]);

        $this->googleCallback()->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_google_routes_are_off_until_configured(): void
    {
        config(['services.google.client_id' => null]);

        $this->get(route('auth.google'))->assertNotFound();
        $this->get(route('student.login'))->assertInertia(fn ($page) => $page->where('googleEnabled', false));
    }
}
