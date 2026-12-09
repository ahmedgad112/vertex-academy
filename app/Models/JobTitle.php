<?php

namespace App\Models;

use Database\Factories\JobTitleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A job title learners and instructors pick when they enrol (e.g. Doctor, Pharmacist).
 * Admins manage the list; inactive titles stay on existing profiles but leave the dropdown.
 */
#[Fillable(['name_en', 'name_ar', 'sort_order', 'is_active'])]
class JobTitle extends Model
{
    /** @use HasFactory<JobTitleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<JobTitle>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<JobTitle>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'ar' && filled($this->name_ar) ? $this->name_ar : $this->name_en;
    }

    /**
     * @return HasMany<StudentProfile, $this>
     */
    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }

    /**
     * @return HasMany<InstructorProfile, $this>
     */
    public function instructorProfiles(): HasMany
    {
        return $this->hasMany(InstructorProfile::class);
    }

    /**
     * Options for the enrol dropdown.
     *
     * @return list<array{id: int, label: string}>
     */
    public static function options(): array
    {
        return self::query()->active()->ordered()->get()
            ->map(fn (JobTitle $title) => ['id' => $title->id, 'label' => $title->label()])
            ->all();
    }
}
