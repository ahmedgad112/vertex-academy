<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared behaviour of the bilingual content models (schools and programs): English/Arabic
 * fields with a fallback, the published and ordered scopes, the picture and a unique slug.
 */
trait HasLocalizedContent
{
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

        return Storage::disk('uploads')->url($this->image_path);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    protected function makeUniqueSlug(): string
    {
        $base = Str::slug((string) $this->name_en) ?: Str::slug((string) $this->name_ar) ?: class_basename($this);
        $slug = $base;
        $counter = 2;

        while (static::query()->where('slug', $slug)->whereKeyNot($this->getKey() ?? 0)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
