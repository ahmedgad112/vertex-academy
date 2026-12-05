<?php

namespace App\Support;

use App\Http\Requests\Instructor\StoreLectureMaterialRequest;
use App\Models\CourseWeek;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use Illuminate\Support\Number;

/**
 * The shape of the weeks, lectures and files sent to the content workspaces
 * (the instructor page and the admin course page).
 */
class CourseContentPresenter
{
    /**
     * A week with everything inside it, for someone who may manage it.
     * The weeks must be loaded with their owner, lectures and materials.
     *
     * @return array<string, mixed>
     */
    public static function week(CourseWeek $week): array
    {
        return [
            'id' => $week->id,
            'title' => $week->title,
            'description' => $week->description,
            'owner_name' => $week->owner?->name,
            'locked' => false,
            'lectures' => $week->lectures->map(fn (Lecture $lecture) => [
                'id' => $lecture->id,
                'title' => $lecture->title,
                'description' => $lecture->description,
                'is_free_preview' => $lecture->is_free_preview,
                'materials' => $lecture->materials->map(fn (LectureMaterial $material) => [
                    'id' => $material->id,
                    'type' => $material->type->value,
                    'type_label' => $material->type->label(),
                    'title' => $material->title,
                    'original_name' => $material->original_name,
                    'size_label' => $material->sizeLabel(),
                    'url' => route('materials.show', $material),
                    'download_url' => route('materials.show', [$material, 'download' => 1]),
                ])->values(),
            ])->values(),
        ];
    }

    public static function maxUploadLabel(): string
    {
        return Number::fileSize(StoreLectureMaterialRequest::MAX_KILOBYTES * 1024);
    }
}
