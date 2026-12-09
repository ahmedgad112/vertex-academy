<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\AdminEmail;
use App\Models\AdminEmailRecipient;
use App\Models\User;
use App\Notifications\AdminMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Works out who an admin email goes to and sends it, one person at a time, keeping count of what got through.
 */
class AdminEmailSender
{
    /** Audiences an admin can pick, besides hand-picked users. */
    public const GROUPS = ['learners', 'instructors', 'admins', 'everyone'];

    public const SELECTED = 'selected';

    /**
     * Active users in an audience, or the hand-picked ones (only active ones still get it).
     *
     * @param  list<int>  $userIds
     * @return Builder<User>
     */
    public static function recipients(string $audience, array $userIds = []): Builder
    {
        $query = User::query()->where('is_active', true)->whereNotNull('email');

        return match ($audience) {
            'learners' => $query->where('role', UserRole::Learner->value),
            'instructors' => $query->where('role', UserRole::Instructor->value),
            'admins' => $query->where('role', UserRole::Admin->value),
            'everyone' => $query,
            default => $query->whereKey($userIds),
        };
    }

    /**
     * Active users per audience, shown next to each choice.
     *
     * @return array<string, int>
     */
    public static function groupCounts(): array
    {
        return collect(self::GROUPS)->mapWithKeys(fn (string $group) => [$group => self::recipients($group)->count()])->all();
    }

    /**
     * Send the email to everyone on the list and record how many went out and how many failed.
     *
     * @param  list<int>  $userIds
     */
    /**
     * A readable random password: letters and digits only, without the ones that look alike (I l 1 O 0 o), so it is easy to copy by eye.
     */
    public static function makePassword(int $length = 12): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $password = '';

        for ($index = 0; $index < $length; $index++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $password;
    }

    public static function deliver(AdminEmail $email, array $userIds, bool $generateMissing = false): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $sent = 0;
        $failed = 0;

        User::query()->whereKey($userIds)->orderBy('id')->each(function (User $user) use ($email, $generateMissing, &$sent, &$failed): void {
            $recipient = ['admin_email_id' => $email->id, 'user_id' => $user->id, 'name' => $user->name, 'email' => $user->email];
            $password = null;
            $generated = false;

            if ($email->resets_passwords) {
                $password = $user->admin_password;

                if (blank($password) && $generateMissing) {
                    $password = self::makePassword();
                    $generated = true;
                }

                if (blank($password)) {
                    $failed++;
                    AdminEmailRecipient::query()->create([...$recipient, 'status' => AdminEmailRecipient::SKIPPED, 'error' => 'no_saved_password']);

                    return;
                }
            }

            try {
                $user->notify(new AdminMessage(
                    EmailTemplates::render($email->subject, $user, $password),
                    EmailTemplates::render($email->body, $user, $password),
                ));

                // Only once the email went out, so nobody is locked out by a password they never received.
                if ($generated) {
                    $user->forceFill(['password' => $password, 'admin_password' => $password, 'remember_token' => Str::random(60)])->save();
                }

                $sent++;
                AdminEmailRecipient::query()->create([...$recipient, 'status' => AdminEmailRecipient::SENT]);
            } catch (Throwable $exception) {
                $failed++;
                AdminEmailRecipient::query()->create([...$recipient, 'status' => AdminEmailRecipient::FAILED, 'error' => Str::limit($exception->getMessage(), 250)]);
                Log::warning('Admin email failed', ['user_id' => $user->id, 'message' => $exception->getMessage()]);
            }
        });

        $email->update(['sent_count' => $sent, 'failed_count' => $failed, 'finished_at' => now()]);
    }
}
