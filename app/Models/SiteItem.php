<?php

namespace App\Models;

use App\Enums\SiteSection;
use Database\Factories\SiteItemFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteItem extends Model
{
    /** @use HasFactory<SiteItemFactory> */
    use HasFactory;

    public const UPLOAD_DISK = 'uploads';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'section',
        'parent_id',
        'slug',
        'title_en',
        'title_ar',
        'subtitle_en',
        'subtitle_ar',
        'body_en',
        'body_ar',
        'image_path',
        'link_url',
        'video_url',
        'video_path',
        'sort_order',
        'is_published',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'section' => SiteSection::class,
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SiteItem $item): void {
            if ($item->section === SiteSection::Schools && blank($item->slug)) {
                $item->slug = $item->makeUniqueSlug();
            }
        });

        static::deleting(function (SiteItem $item): void {
            $item->deleteImage();
            $item->deleteVideo();
        });
    }

    /**
     * @return BelongsTo<SiteItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<SiteItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<SiteItem>  $query
     */
    #[Scope]
    protected function inSection(Builder $query, SiteSection $section): void
    {
        $query->where('section', $section->value)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<SiteItem>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Read a bilingual field, falling back to the other language when empty.
     */
    public function localized(string $field, string $locale): ?string
    {
        $primary = $this->getAttribute("{$field}_{$locale}");

        if (filled($primary)) {
            return $primary;
        }

        $fallback = $this->getAttribute($field.'_'.($locale === 'ar' ? 'en' : 'ar'));

        return filled($fallback) ? $fallback : null;
    }

    public function imageUrl(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        return Storage::disk(self::UPLOAD_DISK)->url($this->image_path);
    }

    public function deleteImage(): void
    {
        if (filled($this->image_path)) {
            Storage::disk(self::UPLOAD_DISK)->delete($this->image_path);
        }
    }

    public function videoFileUrl(): ?string
    {
        if (blank($this->video_path)) {
            return null;
        }

        return Storage::disk(self::UPLOAD_DISK)->url($this->video_path);
    }

    public function deleteVideo(): void
    {
        if (filled($this->video_path)) {
            Storage::disk(self::UPLOAD_DISK)->delete($this->video_path);
        }
    }

    /**
     * Shape used by the public pages.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(string $locale): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->localized('title', $locale),
            'subtitle' => $this->localized('subtitle', $locale),
            'body' => $this->localized('body', $locale),
            'image_url' => $this->imageUrl(),
            'link_url' => $this->link_url,
            'video_url' => $this->video_url,
            'video_file_url' => $this->videoFileUrl(),
        ];
    }

    private function makeUniqueSlug(): string
    {
        $base = Str::slug((string) $this->title_en) ?: 'school';
        $slug = $base;
        $counter = 2;

        while (self::query()->where('slug', $slug)->whereKeyNot($this->getKey() ?? 0)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
