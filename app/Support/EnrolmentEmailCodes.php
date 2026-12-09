<?php

namespace App\Support;

use App\Notifications\EmailVerificationCode;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * 6-digit codes that prove a new learner or instructor owns the email they enrol with
 * (and is a person, not a script). Codes live in the cache; a confirmed email is kept in the session.
 */
class EnrolmentEmailCodes
{
    public const VALID_MINUTES = 10;

    /** Wrong codes allowed before the code is cancelled. */
    public const MAX_ATTEMPTS = 3;

    /** Minutes a confirmed email stays usable for submitting the enrol form. */
    public const VERIFIED_MINUTES = 60;

    public const SESSION_KEY = 'enrol_verified_email';

    /**
     * Create and email a fresh code. False when the email could not be sent.
     */
    public static function send(string $email): bool
    {
        $code = (string) random_int(100000, 999999);

        Cache::put(self::cacheKey($email), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::VALID_MINUTES));

        try {
            Notification::route('mail', $email)->notify(new EmailVerificationCode($code, self::VALID_MINUTES));
        } catch (Throwable $exception) {
            Cache::forget(self::cacheKey($email));
            Log::error('Enrolment email code failed', ['message' => $exception->getMessage()]);

            return false;
        }

        return true;
    }

    /**
     * Check a code. Returns "verified", "invalid" (with attempts left) or "cancelled" (missing, expired or used up).
     *
     * @return array{status: 'verified'|'invalid'|'cancelled', attempts_left: int}
     */
    public static function check(string $email, string $code): array
    {
        $key = self::cacheKey($email);
        $record = Cache::get($key);

        if (! is_array($record)) {
            return ['status' => 'cancelled', 'attempts_left' => 0];
        }

        if (Hash::check($code, $record['hash'])) {
            Cache::forget($key);

            return ['status' => 'verified', 'attempts_left' => 0];
        }

        $attemptsLeft = self::MAX_ATTEMPTS - ($record['attempts'] + 1);

        if ($attemptsLeft <= 0) {
            Cache::forget($key);

            return ['status' => 'cancelled', 'attempts_left' => 0];
        }

        Cache::put($key, ['hash' => $record['hash'], 'attempts' => $record['attempts'] + 1], now()->addMinutes(self::VALID_MINUTES));

        return ['status' => 'invalid', 'attempts_left' => $attemptsLeft];
    }

    public static function markVerified(Session $session, string $email): void
    {
        $session->put(self::SESSION_KEY, [
            'email' => self::normalize($email),
            'expires_at' => now()->addMinutes(self::VERIFIED_MINUTES)->getTimestamp(),
        ]);
    }

    public static function isVerified(Session $session, string $email): bool
    {
        return self::verifiedEmail($session) === self::normalize($email);
    }

    /**
     * The email confirmed in this session, while still fresh.
     */
    public static function verifiedEmail(Session $session): ?string
    {
        $verified = $session->get(self::SESSION_KEY);

        if (! is_array($verified) || ($verified['expires_at'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return is_string($verified['email'] ?? null) ? $verified['email'] : null;
    }

    public static function forget(Session $session): void
    {
        $session->forget(self::SESSION_KEY);
    }

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private static function cacheKey(string $email): string
    {
        return 'enrol-email-code:'.hash('sha256', self::normalize($email));
    }
}
