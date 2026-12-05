<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedContent;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable([
    'slug',
    'name_en',
    'name_ar',
    'description_en',
    'description_ar',
    'image_path',
    'sort_order',
    'is_published',
    'legacy_site_item_id',
])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory, HasLocalizedContent;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (School $school): void {
            if (blank($school->slug)) {
                $school->slug = $school->makeUniqueSlug();
            }
        });
    }

    /**
     * @return HasMany<Program, $this>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Every course of every program of the school.
     *
     * @return HasManyThrough<Course, Program, $this>
     */
    public function courses(): HasManyThrough
    {
        return $this->hasManyThrough(Course::class, Program::class);
    }

    /**
     * The old site content row this school came from. Its children are the school divisions.
     *
     * @return BelongsTo<SiteItem, $this>
     */
    public function legacyItem(): BelongsTo
    {
        return $this->belongsTo(SiteItem::class, 'legacy_site_item_id');
    }

    /**
     * Shape used by the public pages (the same as the site items it replaces).
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(string $locale): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->localized('name', $locale),
            'subtitle' => null,
            'body' => $this->localized('description', $locale),
            'image_url' => $this->imageUrl(),
            'link_url' => null,
            'video_url' => null,
            'video_file_url' => null,
        ];
    }
}
