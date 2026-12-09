<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProgramKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveSchoolRequest;
use App\Models\Program;
use App\Models\School;
use App\Support\SortOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Schools shown on the public site, and the specialties (programs) inside each one.
 */
class SchoolController extends Controller
{
    public function index(): Response
    {
        $schools = School::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->withCount(['programs', 'courses'])
            ->get()
            ->map(fn (School $school) => [
                ...$this->summary($school),
                'programs_count' => $school->programs_count,
                'courses_count' => $school->courses_count,
            ]);

        return Inertia::render('Admin/Schools/Index', [
            'schools' => $schools,
            'unassignedPrograms' => Program::query()->whereNull('school_id')->count(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Schools/Form', [
            'school' => null,
            'programs' => [],
            'kinds' => $this->kindOptions(),
        ]);
    }

    public function store(SaveSchoolRequest $request): RedirectResponse
    {
        $school = new School($this->attributes($request));
        $school->sort_order = SortOrder::next(School::query());
        $school->is_published = $request->boolean('is_published', true);
        $this->syncImage($request, $school);
        $school->save();

        return redirect()
            ->route('admin.schools.edit', $school)
            ->with('success', __('admin.schools.flash.created'));
    }

    public function edit(School $school): Response
    {
        return Inertia::render('Admin/Schools/Form', [
            'school' => [
                ...$this->summary($school),
                'name_en' => $school->name_en,
                'name_ar' => $school->name_ar,
                'description_en' => $school->description_en,
                'description_ar' => $school->description_ar,
            ],
            'programs' => $school->programs()
                ->withCount('courses')
                ->get()
                ->map(fn (Program $program) => [
                    'id' => $program->id,
                    'title' => $program->name_en ?: (string) $program->name_ar,
                    'title_ar' => $program->name_ar,
                    'kind' => $program->kind?->value,
                    'kind_label' => $program->kind?->label(),
                    'image_url' => $program->imageUrl(),
                    'is_published' => $program->is_published,
                    'courses_count' => $program->courses_count,
                ]),
            'kinds' => $this->kindOptions(),
        ]);
    }

    public function update(SaveSchoolRequest $request, School $school): RedirectResponse
    {
        $school->fill($this->attributes($request));
        $school->is_published = $request->boolean('is_published', true);
        $this->syncImage($request, $school);
        $school->save();

        return redirect()
            ->route('admin.schools.edit', $school)
            ->with('success', __('admin.schools.flash.updated'));
    }

    public function destroy(School $school): RedirectResponse
    {
        $this->deleteImage($school->image_path);
        $school->delete();

        return redirect()
            ->route('admin.schools.index')
            ->with('success', __('admin.schools.flash.deleted'));
    }

    public function toggle(School $school): RedirectResponse
    {
        $school->update(['is_published' => ! $school->is_published]);

        return back()->with('success', __($school->is_published ? 'admin.site.flash.item_shown' : 'admin.site.flash.item_hidden'));
    }

    public function move(Request $request, School $school): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        SortOrder::move(School::query()->orderBy('sort_order')->orderBy('id'), $school, $direction);

        return back(303);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveSchoolRequest $request): array
    {
        return $request->safe()->only(['name_en', 'name_ar', 'description_en', 'description_ar']);
    }

    private function syncImage(SaveSchoolRequest $request, School $school): void
    {
        if ($request->hasFile('image')) {
            $this->deleteImage($school->image_path);
            $school->image_path = $request->file('image')->store('schools', 'uploads');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($school->image_path);
            $school->image_path = null;
        }
    }

    private function deleteImage(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('uploads')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(School $school): array
    {
        return [
            'id' => $school->id,
            'slug' => $school->slug,
            'title' => $school->name_en ?: (string) $school->name_ar,
            'title_ar' => $school->name_ar,
            'image_url' => $school->imageUrl(),
            'is_published' => $school->is_published,
            'public_url' => route('schools.show', $school->slug),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function kindOptions(): array
    {
        return collect(ProgramKind::cases())
            ->map(fn (ProgramKind $kind) => ['value' => $kind->value, 'label' => $kind->label()])
            ->all();
    }
}
