<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobTitle;
use App\Support\SortOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The job titles learners and instructors pick from on the enrol form.
 */
class JobTitleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/JobTitles/Index', [
            'jobTitles' => JobTitle::query()
                ->ordered()
                ->withCount(['studentProfiles', 'instructorProfiles'])
                ->get()
                ->map(fn (JobTitle $title) => [
                    'id' => $title->id,
                    'name_en' => $title->name_en,
                    'name_ar' => $title->name_ar,
                    'is_active' => $title->is_active,
                    'people_count' => $title->student_profiles_count + $title->instructor_profiles_count,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        JobTitle::query()->create([
            ...$validated,
            'sort_order' => SortOrder::next(JobTitle::query()),
            'is_active' => true,
        ]);

        return back()->with('success', __('admin.job_titles.flash.created'));
    }

    public function update(Request $request, JobTitle $jobTitle): RedirectResponse
    {
        $jobTitle->update($this->validated($request));

        return back()->with('success', __('admin.job_titles.flash.updated'));
    }

    public function toggle(JobTitle $jobTitle): RedirectResponse
    {
        $jobTitle->update(['is_active' => ! $jobTitle->is_active]);

        return back()->with('success', __($jobTitle->is_active ? 'admin.job_titles.flash.shown' : 'admin.job_titles.flash.hidden'));
    }

    public function move(Request $request, JobTitle $jobTitle): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        SortOrder::move(JobTitle::query()->ordered(), $jobTitle, $direction);

        return back(303);
    }

    /**
     * Titles already on someone's profile are hidden instead, so their data keeps its title.
     */
    public function destroy(JobTitle $jobTitle): RedirectResponse
    {
        if ($jobTitle->studentProfiles()->exists() || $jobTitle->instructorProfiles()->exists()) {
            $jobTitle->update(['is_active' => false]);

            return back()->with('success', __('admin.job_titles.flash.in_use_hidden'));
        }

        $jobTitle->delete();

        return back()->with('success', __('admin.job_titles.flash.deleted'));
    }

    /**
     * @return array{name_en: string, name_ar: ?string}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['nullable', 'string', 'max:120'],
        ]);
    }
}
