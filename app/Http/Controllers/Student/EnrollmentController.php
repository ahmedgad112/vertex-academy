<?php

namespace App\Http\Controllers\Student;

use App\Actions\Courses\EnrollStudentInCourse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SimulateVisaPaymentRequest;
use App\Models\Course;
use App\Support\CoursePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EnrollmentController extends Controller
{
    public function store(Request $request, Course $course, EnrollStudentInCourse $enroll): RedirectResponse
    {
        abort_unless($course->status->value === 'published', 404);

        $enrollment = $enroll->handle($request->user(), $course, confirmPayment: false);

        if ($enrollment->isUnlocked()) {
            return redirect()
                ->route('student.library')
                ->with('success', __('student.flash.added'));
        }

        return redirect()
            ->route('student.courses.checkout', $course)
            ->with('success', __('student.flash.complete_payment'));
    }

    public function checkout(Request $request, Course $course): Response
    {
        abort_unless($course->status->value === 'published', 404);
        abort_if($course->isFree(), 404);

        $enrollment = $request->user()
            ->enrollments()
            ->where('course_id', $course->id)
            ->first();

        return Inertia::render('Student/Catalog/Checkout', [
            'course' => CoursePresenter::toArray($course->load('instructor'), $enrollment),
            'paymentSuccess' => (bool) $request->session()->pull('payment_success', false),
            'declinedCardNumber' => SimulateVisaPaymentRequest::DECLINED_CARD_NUMBER,
        ]);
    }

    public function pay(SimulateVisaPaymentRequest $request, Course $course, EnrollStudentInCourse $enroll): RedirectResponse
    {
        abort_unless($course->status->value === 'published', 404);
        abort_if($course->isFree(), 404);

        if ($request->isDeclinedSimulation()) {
            throw ValidationException::withMessages([
                'card_number' => __('student.checkout.errors.declined'),
            ]);
        }

        // Card details are validated for the simulated gateway UI only — never persisted.
        $enroll->handle($request->user(), $course, confirmPayment: true);

        return redirect()
            ->route('student.courses.checkout', $course)
            ->with('payment_success', true)
            ->with('success', __('student.flash.paid'));
    }
}
