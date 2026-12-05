<?php

namespace App\Models;

use Database\Factories\LectureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['course_week_id', 'title', 'description', 'is_free_preview', 'position'])]
class Lecture extends Model
{
    /** @use HasFactory<LectureFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_free_preview' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CourseWeek, $this>
     */
    public function week(): BelongsTo
    {
        return $this->belongsTo(CourseWeek::class, 'course_week_id');
    }

    /**
     * @return HasMany<LectureMaterial, $this>
     */
    public function materials(): HasMany
    {
        return $this->hasMany(LectureMaterial::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Remove the stored files of every material attached to this lecture.
     */
    public function purgeFiles(): void
    {
        $this->materials()->get()->each(fn (LectureMaterial $material) => $material->deleteFile());
    }
}
