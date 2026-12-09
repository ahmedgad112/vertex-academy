<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One-time 6-digit codes for "forgot password", stored hashed in password_reset_tokens.
 */
class PasswordResetCodes
{
    public const TABLE = 'password_reset_tokens';

    public const VALID_MINUTES = 10;

    /**
     * Create a fresh code for the account and email it. Unknown emails get nothing,
     * but the caller answers the same way, so nobody can tell which emails have accounts.
     */
    public static function send(string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! $user->is_active) {
            return;
        }

        $code = (string) random_int(100000, 999999);

        DB::table(self::TABLE)->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($code), 'created_at' => now()],
        );

        try {
            $user->notify(new PasswordResetCode($code, self::VALID_MINUTES));
        } catch (Throwable $exception) {
            Log::error('Password reset code email failed', ['user_id' => $user->id, 'message' => $exception->getMessage()]);
        }
    }

    /**
     * The account the code belongs to, when the code is right and still fresh. The code is then used up.
     */
    public static function consume(string $email, string $code): ?User
    {
        $record = DB::table(self::TABLE)->where('email', $email)->first();

        if ($record === null || Carbon::parse($record->created_at)->addMinutes(self::VALID_MINUTES)->isPast()) {
            return null;
        }

        if (! Hash::check($code, $record->token)) {
            return null;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! $user->is_active) {
            return null;
        }

        DB::table(self::TABLE)->where('email', $email)->delete();

        return $user;
    }

    /**
     * Void any pending code for the email, so it can no longer be used.
     */
    public static function forget(string $email): void
    {
        DB::table(self::TABLE)->where('email', $email)->delete();
    }
}
