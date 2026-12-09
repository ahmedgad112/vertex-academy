<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProgramKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProgramRequest;
use App\Models\Program;
use App\Models\School;
use App\Support\SortOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Specialties (programs) inside a school. Courses link to one of these.
 */
class ProgramController extends Controller
{
    public function create(School $school): Response
    {
        return Inertia::render('Admin/Schools/ProgramForm', [
            'school' => ['id' => $school->id, 'title' => $school->name_en ?: (string) $school->name_ar],
            'program' => null,
            'kinds' => $this->kindOptions(),
        ]);
    }

    public function store(SaveProgramRequest $request, School $school): RedirectResponse
    {
        $program = new Program($this->attributes($request));
        $program->school_id = $school->id;
        $program->sort_order = SortOrder::next(Program::query()->where('school_id', $school->id));
        $program->is_published = $request->boolean('is_published', true);
        $this->syncImage($request, $program);
        $program->save();

        return redirect()
            ->route('admin.schools.edit', $school)
            ->with('success', __('admin.schools.flash.program_created'));
    }

    public function edit(Program $program): Response
    {
        $school = $program->school;

        return Inertia::render('Admin/Schools/ProgramForm', [
            'school' => $school ? ['id' => $school->id, 'title' => $school->name_en ?: (string) $school->name_ar] : null,
            'program' => [
                'id' => $program->id,
                'kind' => $program->kind?->value,
                'name_en' => $program->name_en,
                'name_ar' => $program->name_ar,
                'subtitle_en' => $program->subtitle_en,
                'subtitle_ar' => $program->subtitle_ar,
                'description_en' => $program->description_en,
                'description_ar' => $program->description_ar,
                'link_url' => $program->link_url,
                'video_url' => $program->video_url,
                'image_url' => $program->imageUrl(),
                'is_published' => $program->is_published,
            ],
            'kinds' => $this->kindOptions(),
        ]);
    }

    public function update(SaveProgramRequest $request, Program $program): RedirectResponse
    {
        $program->fill($this->attributes($request));
        $program->is_published = $request->boolean('is_published', true);
        $this->syncImage($request, $program);
        $program->save();

        return $this->backToSchool($program, 'admin.schools.flash.program_updated');
    }

    public function destroy(Program $program): RedirectResponse
    {
        if (filled($program->image_path)) {
            Storage::disk('uploads')->delete($program->image_path);
        }

        $program->delete();

        return $this->backToSchool($program, 'admin.schools.flash.program_deleted');
    }

    public function toggle(Program $program): RedirectResponse
    {
        $program->update(['is_published' => ! $program->is_published]);

        return back()->with('success', __($program->is_published ? 'admin.site.flash.item_shown' : 'admin.site.flash.item_hidden'));
    }

    public function move(Request $request, Program $program): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        SortOrder::move(
            Program::query()->where('school_id', $program->school_id)->orderBy('sort_order')->orderBy('id'),
            $program,
            $direction,
        );

        return back(303);
    }

    private function backToSchool(Program $program, string $message): RedirectResponse
    {
        $route = $program->school_id
            ? redirect()->route('admin.schools.edit', $program->school_id)
            : redirect()->route('admin.schools.index');

        return $route->with('success', __($message));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveProgramRequest $request): array
    {
        return $request->safe()->only([
            'kind', 'name_en', 'name_ar', 'subtitle_en', 'subtitle_ar',
            'description_en', 'description_ar', 'link_url', 'video_url',
        ]);
    }

    private function syncImage(SaveProgramRequest $request, Program $program): void
    {
        if ($request->hasFile('image')) {
            if (filled($program->image_path)) {
                Storage::disk('uploads')->delete($program->image_path);
            }
            $program->image_path = $request->file('image')->store('programs', 'uploads');
        } elseif ($request->boolean('remove_image')) {
            if (filled($program->image_path)) {
                Storage::disk('uploads')->delete($program->image_path);
            }
            $program->image_path = null;
        }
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
