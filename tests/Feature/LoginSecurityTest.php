<?php

namespace Tests\Feature;

use App\Http\Middleware\RejectSqlInjectionPayloads;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_account_locks_for_fifteen_minutes_after_five_wrong_passwords(): void
    {
        $user = User::factory()->student()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('student.login'), ['login' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('login');
        }

        $this->post(route('student.login'), ['login' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => __('auth.throttle', ['seconds' => 900, 'minutes' => 15])]);
        $this->assertGuest();

        $this->travel(16)->minutes();

        $this->post(route('student.login'), ['login' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_error_says_how_many_attempts_are_left(): void
    {
        $user = User::factory()->student()->create();

        $this->post(route('student.login'), ['login' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['login' => __('auth.failed').' '.__('auth.attempts_left', ['count' => 4])]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function injectionPayloads(): array
    {
        return [
            'classic or' => ["admin' OR '1'='1"],
            'numeric or' => ['1 or 1=1--'],
            'comment' => ["admin'--"],
            'union' => ['x UNION SELECT password FROM users'],
            'stacked drop' => ['abc; DROP TABLE users'],
            'time based' => ["1' AND SLEEP(5)"],
            'schema probe' => ['select * from information_schema.tables'],
        ];
    }

    #[DataProvider('injectionPayloads')]
    public function test_sql_injection_payloads_are_refused_in_any_text_field(string $payload): void
    {
        $this->assertTrue(RejectSqlInjectionPayloads::looksLikeInjection($payload));

        $this->from(route('student.login'))
            ->post(route('student.login'), ['login' => $payload, 'password' => 'whatever'])
            ->assertSessionHasErrors(['login' => __('security.sql_blocked')]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ordinaryText(): array
    {
        return [
            'english' => ['Please select the best course for me and drop me a line.'],
            'arabic' => ['أرغب في التسجيل في دورة الجودة؛ وشكرًا'],
            'quotes' => ['He said "yes"; then we updated the plan.'],
            'apostrophe' => ["O'Brien's lab — union of quality & safety"],
            'email' => ['o.brien+test@example.com'],
        ];
    }

    #[DataProvider('ordinaryText')]
    public function test_ordinary_text_is_not_mistaken_for_sql(string $text): void
    {
        $this->assertFalse(RejectSqlInjectionPayloads::looksLikeInjection($text));
    }

    public function test_passwords_may_contain_any_characters(): void
    {
        $user = User::factory()->student()->create(['password' => "p' OR '1'='1"]);

        $this->post(route('student.login'), ['login' => $user->email, 'password' => "p' OR '1'='1"]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_responses_carry_security_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
