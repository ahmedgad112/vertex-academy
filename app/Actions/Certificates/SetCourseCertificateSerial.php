<?php

namespace App\Actions\Certificates;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetCourseCertificateSerial
{
    /**
     * Set or create the course certificate serial for one enrolled learner.
     * Existing certificates keep their sequence and publication state.
     */
    public function handle(Course $course, User $user, string $serial): Certificate
    {
        $serial = trim($serial);

        if ($serial === '') {
            throw ValidationException::withMessages([
                'serial' => __('admin.certificates.serial.required'),
            ]);
        }

        $enrolled = Enrollment::query()
            ->where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $enrolled) {
            throw ValidationException::withMessages([
                'user_id' => __('admin.certificates.generate_one.not_enrolled'),
            ]);
        }

        $duplicate = Certificate::query()
            ->where('serial', $serial)
            ->where(function ($query) use ($course, $user): void {
                $query
                    ->where('course_id', '!=', $course->id)
                    ->orWhere('user_id', '!=', $user->id);
            })
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'serial' => __('admin.certificates.serial.taken'),
            ]);
        }

        return DB::transaction(function () use ($course, $user, $serial): Certificate {
            $certificate = Certificate::query()
                ->where('course_id', $course->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($certificate !== null) {
                $certificate->update(['serial' => $serial]);

                return $certificate->fresh();
            }

            $user->loadMissing('studentProfile.batch');
            $batch = $user->studentProfile?->batch;

            if ($batch === null) {
                throw ValidationException::withMessages([
                    'user_id' => __('admin.certificates.generate_one.no_batch'),
                ]);
            }

            $user->ensureCertificateToken();

            $sequence = Certificate::nextSequence();

            return Certificate::query()->create([
                'user_id' => $user->id,
                'batch_id' => $batch->id,
                'course_id' => $course->id,
                'certificate_design_id' => null,
                'sequence' => $sequence,
                'serial' => $serial,
                'issued_at' => now(),
            ]);
        });
    }
}
