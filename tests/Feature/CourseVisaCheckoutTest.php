<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Http\Requests\Student\SimulateVisaPaymentRequest;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseVisaCheckoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    protected function validVisaPayload(): array
    {
        return [
            'card_number' => '4111 1111 1111 1111',
            'cardholder_name' => 'Vertex Learner',
            'expiry' => '12/30',
            'cvv' => '123',
        ];
    }

    public function test_checkout_page_renders_visa_card_entry_for_pending_paid_enrollment(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->paid()->create([
            'currency' => 'EGP',
            'price_cents' => 99000,
        ]);

        $this->actingAs($student)
            ->post(route('student.courses.enroll', $course->slug))
            ->assertRedirect(route('student.courses.checkout', $course->slug));

        $this->actingAs($student)
            ->get(route('student.courses.checkout', $course->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Catalog/Checkout')
                ->where('course.slug', $course->slug)
                ->where('course.enrollment.status', EnrollmentStatus::PendingPayment->value)
                ->where('course.enrollment.unlocked', false)
                ->where('paymentSuccess', false)
                ->where('declinedCardNumber', SimulateVisaPaymentRequest::DECLINED_CARD_NUMBER));
    }

    public function test_simulated_visa_payment_unlocks_enrollment_and_returns_to_checkout_success(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->paid()->create();

        $this->actingAs($student)->post(route('student.courses.enroll', $course->slug));

        $this->actingAs($student)
            ->post(route('student.courses.pay', $course->slug), $this->validVisaPayload())
            ->assertRedirect(route('student.courses.checkout', $course->slug));

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active->value,
            'amount_paid_cents' => $course->price_cents,
        ]);

        $this->actingAs($student)
            ->get(route('student.courses.checkout', $course->slug))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Catalog/Checkout')
                ->where('paymentSuccess', true)
                ->where('course.enrollment.unlocked', true));
    }

    public function test_declined_simulated_card_keeps_enrollment_locked(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->paid()->create();

        $this->actingAs($student)->post(route('student.courses.enroll', $course->slug));

        $this->actingAs($student)
            ->from(route('student.courses.checkout', $course->slug))
            ->post(route('student.courses.pay', $course->slug), [
                ...$this->validVisaPayload(),
                'card_number' => SimulateVisaPaymentRequest::DECLINED_CARD_NUMBER,
            ])
            ->assertRedirect(route('student.courses.checkout', $course->slug))
            ->assertSessionHasErrors('card_number');

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::PendingPayment->value,
            'amount_paid_cents' => 0,
        ]);
    }

    public function test_pay_without_card_fields_is_rejected_and_keeps_course_locked(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->paid()->create();

        $this->actingAs($student)->post(route('student.courses.enroll', $course->slug));

        $this->actingAs($student)
            ->from(route('student.courses.checkout', $course->slug))
            ->post(route('student.courses.pay', $course->slug))
            ->assertRedirect(route('student.courses.checkout', $course->slug))
            ->assertSessionHasErrors(['card_number', 'cardholder_name', 'expiry', 'cvv']);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::PendingPayment->value,
        ]);
    }

    public function test_learner_can_open_learn_page_only_after_successful_simulated_payment(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->paid()->create();

        $this->actingAs($student)->post(route('student.courses.enroll', $course->slug));

        $this->actingAs($student)
            ->get(route('student.courses.learn', $course->slug))
            ->assertRedirect();

        $this->actingAs($student)
            ->post(route('student.courses.pay', $course->slug), $this->validVisaPayload())
            ->assertRedirect(route('student.courses.checkout', $course->slug));

        $this->actingAs($student)
            ->get(route('student.courses.learn', $course->slug))
            ->assertOk();
    }
}
