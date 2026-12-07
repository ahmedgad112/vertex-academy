<?php

namespace App\Actions\Certificates;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateCourseCertificate
{
    /**
     * Issue a certificate for one enrolled learner on this course.
     * Learners who already hold one keep their existing serial.
     */
    public function handle(Course $course, User $user): Certificate
    {
        $existing = Certificate::query()
            ->where('course_id', $course->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null) {
            return $existing;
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

        $user->loadMissing('studentProfile.batch');
        $batch = $user->studentProfile?->batch;

        if ($batch === null) {
            throw ValidationException::withMessages([
                'user_id' => __('admin.certificates.generate_one.no_batch'),
            ]);
        }

        return DB::transaction(function () use ($course, $user, $batch): Certificate {
            $alreadyIssued = Certificate::query()
                ->where('course_id', $course->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($alreadyIssued !== null) {
                return $alreadyIssued;
            }

            $user->ensureCertificateToken();

            $sequence = Certificate::nextSequence();

            return Certificate::query()->create([
                'user_id' => $user->id,
                'batch_id' => $batch->id,
                'course_id' => $course->id,
                'certificate_design_id' => null,
                'sequence' => $sequence,
                'serial' => Certificate::serialFor($sequence),
                'issued_at' => now(),
            ]);
        });
    }
}
