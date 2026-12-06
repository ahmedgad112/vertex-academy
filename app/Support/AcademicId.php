<?php

namespace App\Support;

use App\Models\StudentProfile;
use Illuminate\Support\Facades\DB;

class AcademicId
{
    /**
     * Generate the next unique learner serial number (e.g. VA-2026-000142).
     */
    public static function next(): string
    {
        $year = now()->format('Y');
        $prefix = "VA-{$year}-";

        $latest = StudentProfile::query()
            ->where('academic_id', 'like', $prefix.'%')
            ->orderByDesc('academic_id')
            ->value('academic_id');

        $sequence = 1;

        if (is_string($latest) && preg_match('/^VA-\d{4}-(\d{6})$/', $latest, $matches) === 1) {
            $sequence = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = sprintf('VA-%s-%06d', $year, $sequence);
            $exists = StudentProfile::query()->where('academic_id', $candidate)->exists();
            $sequence++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Assign a serial number inside a transaction when the profile has none.
     */
    public static function assignTo(StudentProfile $profile): string
    {
        if (filled($profile->academic_id)) {
            return (string) $profile->academic_id;
        }

        return DB::transaction(function () use ($profile) {
            $profile->refresh();

            if (filled($profile->academic_id)) {
                return (string) $profile->academic_id;
            }

            $academicId = self::next();
            $profile->forceFill(['academic_id' => $academicId])->save();

            return $academicId;
        });
    }
}
