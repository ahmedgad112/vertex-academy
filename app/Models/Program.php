<?php

namespace App\Models;

use App\Enums\ProgramKind;
use App\Models\Concerns\HasLocalizedContent;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'school_id',
    'kind',
    'slug',
    'name_en',
    'name_ar',
    'subtitle_en',
    'subtitle_ar',
    'description_en',
    'description_ar',
    'image_path',
    'link_url',
    'video_url',
    'sort_order',
    'is_published',
    'legacy_site_item_id',
])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory, HasLocalizedContent;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ProgramKind::class,
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Program $program): void {
            if (blank($program->slug)) {
                $program->slug = $program->makeUniqueSlug();
            }
        });
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * The old site content row this program came from. Its children are the program waves.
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
            'subtitle' => $this->localized('subtitle', $locale),
            'body' => $this->localized('description', $locale),
            'image_url' => $this->imageUrl(),
            'link_url' => $this->link_url,
            'video_url' => $this->video_url,
            'video_file_url' => null,
        ];
    }
}
