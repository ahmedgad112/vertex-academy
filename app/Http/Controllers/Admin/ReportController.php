<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Support\AdminReportsPresenter;
use App\Support\PeopleBreakdown;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::ViewReports->value);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'batch_id' => ['nullable', 'integer', 'min:1'],
            'course_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $payload = AdminReportsPresenter::toArray([
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'batch_id' => $validated['batch_id'] ?? null,
            'course_id' => $validated['course_id'] ?? null,
        ]);

        return Inertia::render('Admin/Reports/Index', [
            'summary' => $payload['summary'],
            'learnersPerBatch' => $payload['learners_per_batch'],
            'enrollmentsPerCourse' => $payload['enrollments_per_course'],
            'certificates' => $payload['certificates'],
            'attendance' => $payload['attendance'],
            'batchOptions' => $payload['batch_options'],
            'courseOptions' => $payload['course_options'],
            'filters' => $payload['filters'],
            'people' => PeopleBreakdown::toArray(),
        ]);
    }

    public function show(Request $request, string $section): Response
    {
        Gate::authorize(Permission::ViewReports->value);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'batch_id' => ['nullable', 'integer', 'min:1'],
            'course_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:32'],
        ]);

        try {
            $detail = AdminReportsPresenter::detail($section, [
                'from' => $validated['from'] ?? null,
                'to' => $validated['to'] ?? null,
                'batch_id' => $validated['batch_id'] ?? null,
                'course_id' => $validated['course_id'] ?? null,
                'status' => $validated['status'] ?? null,
            ]);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        return Inertia::render('Admin/Reports/Detail', [
            'section' => $detail['section'],
            'titleKey' => $detail['title_key'],
            'columns' => $detail['columns'],
            'rows' => $detail['rows'],
            'filters' => $detail['filters'],
            'meta' => $detail['meta'],
        ]);
    }
}
