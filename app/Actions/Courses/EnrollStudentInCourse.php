<?php

namespace App\Actions\Courses;

use App\Enums\ActivityAction;
use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EnrollStudentInCourse
{
    /**
     * Enroll a student in a course.
     *
     * When `$asAdmin` is true, unpublished (non-archived) courses are allowed and
     * paid courses are unlocked immediately without checkout.
     */
    public function handle(
        User $student,
        Course $course,
        bool $confirmPayment = false,
        bool $asAdmin = false,
    ): Enrollment {
        if ($asAdmin) {
            if ($course->status === CourseStatus::Archived) {
                throw ValidationException::withMessages([
                    'course' => __('admin.courses.enroll.archived'),
                ]);
            }

            $confirmPayment = true;
        } elseif ($course->status !== CourseStatus::Published) {
            throw ValidationException::withMessages([
                'course' => 'This course is not available for enrollment.',
            ]);
        }

        $wasNew = false;
        $previousStatus = null;

        $enrollment = DB::transaction(function () use ($student, $course, $confirmPayment, $asAdmin, &$wasNew, &$previousStatus) {
            $enrollment = Enrollment::query()->firstOrNew([
                'user_id' => $student->id,
                'course_id' => $course->id,
            ]);

            $wasNew = ! $enrollment->exists;
            $previousStatus = $enrollment->exists ? $enrollment->status : null;

            if ($enrollment->exists && $enrollment->isUnlocked()) {
                return $enrollment;
            }

            $holdsSeat = $enrollment->exists && $enrollment->status !== EnrollmentStatus::Cancelled;

            if (! $holdsSeat && ! $course->hasAvailableSeats()) {
                throw ValidationException::withMessages([
                    'course' => 'This course is full.',
                ]);
            }

            if ($course->isFree()) {
                $enrollment->fill([
                    'status' => EnrollmentStatus::Active,
                    'amount_paid_cents' => 0,
                    'currency' => $course->currency,
                    'payment_reference' => null,
                    'paid_at' => now(),
                    'unlocked_at' => now(),
                ])->save();

                return $enrollment->fresh(['course', 'user']);
            }

            if (! $confirmPayment) {
                $enrollment->fill([
                    'status' => EnrollmentStatus::PendingPayment,
                    'amount_paid_cents' => 0,
                    'currency' => $course->currency,
                ])->save();

                return $enrollment->fresh(['course', 'user']);
            }

            $enrollment->fill([
                'status' => EnrollmentStatus::Active,
                'amount_paid_cents' => $course->price_cents,
                'currency' => $course->currency,
                'payment_reference' => ($asAdmin ? 'ADMIN-' : 'PAY-').Str::upper(Str::random(10)),
                'paid_at' => now(),
                'unlocked_at' => now(),
            ])->save();

            return $enrollment->fresh(['course', 'user']);
        });

        $this->logEnrollment($student, $course, $enrollment, $wasNew, $previousStatus, $asAdmin);

        return $enrollment;
    }

    private function logEnrollment(
        User $student,
        Course $course,
        Enrollment $enrollment,
        bool $wasNew,
        mixed $previousStatus,
        bool $asAdmin,
    ): void {
        if (! $wasNew && $previousStatus === $enrollment->status) {
            return;
        }

        $actor = Auth::user() ?? $student;
        $action = $wasNew ? ActivityAction::EnrollmentCreated : ActivityAction::EnrollmentUpdated;

        ActivityLogger::record(
            $action,
            'course',
            (string) $course->id,
            trim($student->name.' · '.$course->title),
            [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'course_id' => $course->id,
                'course_title' => $course->title,
                'status' => $enrollment->status->value,
                'by_admin' => $asAdmin,
            ],
            $actor instanceof User ? $actor : $student,
        );
    }
}
