<?php

namespace App\Actions\Enrollments;

use App\Enums\ActivityAction;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class RevokeEnrollmentPayment
{
    /**
     * Clear payment fields on an enrollment and store the revocation reason.
     */
    public function handle(
        Enrollment $enrollment,
        string $note,
        ?User $actor = null,
    ): Enrollment {
        $enrollment->loadMissing(['course:id,title,type,price_cents,currency', 'user:id,name,email']);

        $note = trim($note);

        if ($note === '') {
            throw ValidationException::withMessages([
                'note' => __('admin.finances.revoke_paid.note_required'),
            ]);
        }

        if ($enrollment->paid_at === null || (int) $enrollment->amount_paid_cents <= 0) {
            throw ValidationException::withMessages([
                'enrollment' => __('admin.finances.revoke_paid.not_paid'),
            ]);
        }

        $previousAmount = (int) $enrollment->amount_paid_cents;
        $previousReference = $enrollment->payment_reference;
        $previousPaidAt = $enrollment->paid_at?->toIso8601String();

        $enrollment->fill([
            'amount_paid_cents' => 0,
            'payment_reference' => null,
            'paid_at' => null,
            'payment_revoked_at' => now(),
            'payment_revocation_note' => $note,
        ])->save();

        $enrollment = $enrollment->fresh(['course', 'user']);

        $actor ??= Auth::user() instanceof User ? Auth::user() : null;
        $learner = $enrollment->user;
        $course = $enrollment->course;

        ActivityLogger::record(
            ActivityAction::EnrollmentPaymentRevoked,
            'enrollment',
            (string) $enrollment->id,
            trim(($learner?->name ?? '').' · '.($course?->title ?? '')),
            [
                'enrollment_id' => $enrollment->id,
                'student_id' => $enrollment->user_id,
                'student_name' => $learner?->name,
                'course_id' => $enrollment->course_id,
                'course_title' => $course?->title,
                'previous_amount_paid_cents' => $previousAmount,
                'previous_payment_reference' => $previousReference,
                'previous_paid_at' => $previousPaidAt,
                'note' => $note,
                'payment_revoked_at' => $enrollment->payment_revoked_at?->toIso8601String(),
                'manual' => true,
            ],
            $actor,
        );

        return $enrollment;
    }
}
