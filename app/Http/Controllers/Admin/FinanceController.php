<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Enrollments\MarkEnrollmentAsPaid;
use App\Actions\Enrollments\RevokeEnrollmentPayment;
use App\Enums\EnrollmentStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarkEnrollmentAsPaidRequest;
use App\Http\Requests\Admin\RevokeEnrollmentPaymentRequest;
use App\Models\Enrollment;
use App\Support\FinanceOrdersPresenter;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::ViewReports->value);

        $validated = $request->validate([
            'course_id' => ['nullable', 'integer', 'min:1'],
            'student' => ['nullable', 'string', 'max:120'],
            'id' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_column(EnrollmentStatus::cases(), 'value'))],
        ]);

        $filters = [
            'course_id' => $validated['course_id'] ?? null,
            'student' => $validated['student'] ?? null,
            'id' => $validated['id'] ?? null,
            'status' => $validated['status'] ?? null,
        ];

        // Search / status filters only apply inside a selected course detail.
        if (! $filters['course_id']) {
            $filters['student'] = null;
            $filters['id'] = null;
            $filters['status'] = null;
        }

        $payload = FinanceOrdersPresenter::toArray($filters);

        return Inertia::render('Admin/Finances/Index', [
            'view' => $payload['view'],
            'courses' => $payload['courses'],
            'selectedCourse' => $payload['selected_course'],
            'summary' => $payload['summary'],
            'courseOptions' => $payload['course_options'],
            'filters' => [
                'course_id' => $filters['course_id'] ? (int) $filters['course_id'] : null,
                'student' => filled($filters['student']) ? (string) $filters['student'] : null,
                'id' => filled($filters['id']) ? (string) $filters['id'] : null,
                'status' => EnrollmentStatus::tryFrom((string) ($filters['status'] ?? ''))?->value,
            ],
            'statuses' => collect(EnrollmentStatus::cases())->map(fn (EnrollmentStatus $case) => [
                'value' => $case->value,
                'label' => $case->label(),
            ])->values()->all(),
        ]);
    }

    public function markPaid(
        MarkEnrollmentAsPaidRequest $request,
        Enrollment $enrollment,
        MarkEnrollmentAsPaid $markPaid,
    ): RedirectResponse {
        $paidAt = $request->filled('paid_at')
            ? Carbon::parse((string) $request->input('paid_at'), config('app.timezone'))
            : null;

        $markPaid->handle(
            $enrollment,
            $request->amountPaidCents(),
            $paidAt,
            $request->validated('payment_reference'),
            $request->user(),
        );

        return back()->with('success', __('admin.finances.mark_paid.flash'));
    }

    public function revokePaid(
        RevokeEnrollmentPaymentRequest $request,
        Enrollment $enrollment,
        RevokeEnrollmentPayment $revokePaid,
    ): RedirectResponse {
        $revokePaid->handle(
            $enrollment,
            $request->note(),
            $request->user(),
        );

        return back()->with('success', __('admin.finances.revoke_paid.flash'));
    }
}
