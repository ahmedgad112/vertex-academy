<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class SyncStudentPasswordsFromId extends Command
{
    protected $signature = 'students:sync-passwords-from-id';

    protected $description = 'Set each student password to their national ID / passport (student_profiles.id_passport).';

    public function handle(): int
    {
        $updated = 0;
        $skipped = 0;

        User::query()
            ->where('role', UserRole::Learner->value)
            ->with('studentProfile:id,user_id,id_passport')
            ->orderBy('id')
            ->each(function (User $user) use (&$updated, &$skipped): void {
                $idPassport = trim((string) $user->studentProfile?->id_passport);

                if ($idPassport === '') {
                    $skipped++;

                    return;
                }

                // The User `password` cast hashes with Hash::make.
                $user->forceFill([
                    'password' => $idPassport,
                ])->save();

                $updated++;
            });

        $this->info("Updated {$updated} student password(s). Skipped {$skipped} without an ID / passport.");

        return self::SUCCESS;
    }
}
