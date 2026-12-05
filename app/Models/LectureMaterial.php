<?php

namespace App\Models;

use App\Enums\MaterialType;
use Database\Factories\LectureMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

#[Fillable([
    'lecture_id',
    'type',
    'title',
    'path',
    'original_name',
    'mime_type',
    'size_bytes',
    'position',
])]
class LectureMaterial extends Model
{
    /** @use HasFactory<LectureMaterialFactory> */
    use HasFactory;

    /**
     * Course files live on the private disk and are only served through
     * an authorized controller.
     */
    public const DISK = 'local';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MaterialType::class,
            'size_bytes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lecture, $this>
     */
    public function lecture(): BelongsTo
    {
        return $this->belongsTo(Lecture::class);
    }

    public function course(): Course
    {
        return $this->lecture->week->course;
    }

    public function sizeLabel(): string
    {
        return Number::fileSize($this->size_bytes);
    }

    public function deleteFile(): void
    {
        Storage::disk(self::DISK)->delete($this->path);
    }
}
