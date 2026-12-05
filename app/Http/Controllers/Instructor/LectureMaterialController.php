<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\MaterialType;
use App\Http\Controllers\Concerns\RedirectsToCourseContent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreLectureMaterialRequest;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class LectureMaterialController extends Controller
{
    use RedirectsToCourseContent;

    public function store(StoreLectureMaterialRequest $request, Lecture $lecture): RedirectResponse
    {
        $file = $request->file('file');
        $courseId = $lecture->week->course_id;
        $extension = strtolower($file->getClientOriginalExtension());

        $path = $file->storeAs(
            "course-materials/{$courseId}",
            Str::uuid()->toString().'.'.$extension,
            LectureMaterial::DISK,
        );

        $lecture->materials()->create([
            'type' => MaterialType::fromExtension($extension),
            'title' => $request->input('title') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'position' => ((int) $lecture->materials()->max('position')) + 1,
        ]);

        return $this->backToCourseContent($request, $courseId, __('instructor.flash.material_uploaded'));
    }

    public function destroy(Request $request, LectureMaterial $material): RedirectResponse
    {
        $courseId = $material->course()->id;

        Gate::authorize('manage', $material->lecture->week);

        $material->deleteFile();
        $material->delete();

        return $this->backToCourseContent($request, $courseId, __('instructor.flash.material_deleted'));
    }
}
