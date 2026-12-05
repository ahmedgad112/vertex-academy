<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBatchRequest;
use App\Models\Batch;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BatchController extends Controller
{
    /**
     * Every batch with its course, plus the courses a new batch can be linked to.
     */
    public function index(): Response
    {
        $batches = Batch::query()
            ->with('course:id,title')
            ->withCount(['studentProfiles as enrolled_students_count', 'certificates'])
            ->orderBy('course_id')
            ->orderBy('number')
            ->get()
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'number' => $batch->number,
                'name' => $batch->name,
                'course_id' => $batch->course_id,
                'course' => $batch->course?->title,
                'students' => $batch->enrolled_students_count,
                'certificates' => $batch->certificates_count,
                'created_at' => $batch->created_at?->toDateString(),
            ])
            ->all();

        return Inertia::render('Admin/Batches/Index', [
            'batches' => $batches,
            'courses' => Course::query()
                ->orderBy('title')
                ->get(['id', 'title'])
                ->map(fn (Course $course) => ['id' => $course->id, 'title' => $course->title])
                ->all(),
        ]);
    }

    /**
     * Create the next batch of the chosen course (Batch 1, 2, 3, ... per course).
     */
    public function store(StoreBatchRequest $request): RedirectResponse
    {
        $batch = Batch::createNext(
            $request->integer('course_id'),
            $request->filled('name') ? trim($request->string('name')->toString()) : null,
        );

        return redirect()
            ->route('admin.batches.index')
            ->with('success', "{$batch->name} created.");
    }
}
