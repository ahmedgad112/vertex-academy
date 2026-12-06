<?php

namespace App\Actions\Enrollments;

use App\Enums\ActivityAction;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\ActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarkEnrollmentAsPaid
{
    /**
     * Record a manual payment against an existing enrollment.
     */
    public function handle(
        Enrollment $enrollment,
        ?int $amountPaidCents = null,
        ?CarbonInterface $paidAt = null,
        ?string $paymentReference = null,
        ?User $actor = null,
    ): Enrollment {
        $enrollment->loadMissing(['course:id,title,type,price_cents,currency', 'user:id,name,email']);

        if ($enrollment->status === EnrollmentStatus::Cancelled) {
            throw ValidationException::withMessages([
                'enrollment' => __('admin.finances.mark_paid.cancelled'),
            ]);
        }

        if ($enrollment->course?->isFree()) {
            throw ValidationException::withMessages([
                'enrollment' => __('admin.finances.mark_paid.free_course'),
            ]);
        }

        if ($enrollment->paid_at !== null && (int) $enrollment->amount_paid_cents > 0) {
            throw ValidationException::withMessages([
                'enrollment' => __('admin.finances.mark_paid.already_paid'),
            ]);
        }

        $amount = $amountPaidCents ?? (int) ($enrollment->course?->price_cents ?? 0);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('admin.finances.mark_paid.invalid_amount'),
            ]);
        }

        $paidAt ??= now();
        $reference = filled($paymentReference)
            ? trim((string) $paymentReference)
            : 'ADMIN-PAID-'.Str::upper(Str::random(10));

        $status = $enrollment->status === EnrollmentStatus::Completed
            ? EnrollmentStatus::Completed
            : EnrollmentStatus::Active;

        $enrollment->fill([
            'status' => $status,
            'amount_paid_cents' => $amount,
            'currency' => $enrollment->course?->currency ?? $enrollment->currency ?? 'EGP',
            'payment_reference' => $reference,
            'paid_at' => $paidAt,
            'payment_revoked_at' => null,
            'payment_revocation_note' => null,
            'unlocked_at' => $enrollment->unlocked_at ?? $paidAt,
        ])->save();

        $enrollment = $enrollment->fresh(['course', 'user']);

        $actor ??= Auth::user() instanceof User ? Auth::user() : null;
        $learner = $enrollment->user;
        $course = $enrollment->course;

        ActivityLogger::record(
            ActivityAction::EnrollmentPaymentMarked,
            'enrollment',
            (string) $enrollment->id,
            trim(($learner?->name ?? '').' · '.($course?->title ?? '')),
            [
                'enrollment_id' => $enrollment->id,
                'student_id' => $enrollment->user_id,
                'student_name' => $learner?->name,
                'course_id' => $enrollment->course_id,
                'course_title' => $course?->title,
                'amount_paid_cents' => $enrollment->amount_paid_cents,
                'payment_reference' => $enrollment->payment_reference,
                'status' => $enrollment->status->value,
                'paid_at' => $enrollment->paid_at?->toIso8601String(),
                'manual' => true,
            ],
            $actor,
        );

        return $enrollment;
    }
}
