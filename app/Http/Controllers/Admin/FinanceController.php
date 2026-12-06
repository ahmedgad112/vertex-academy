<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Support\FinanceOrdersPresenter;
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

        $payload = FinanceOrdersPresenter::toArray($filters);

        return Inertia::render('Admin/Finances/Index', [
            'courses' => $payload['courses'],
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
}
