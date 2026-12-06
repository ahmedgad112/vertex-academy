<?php

namespace App\Models;

use App\Support\SeatingNumber;
use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'number',
    'name',
    'seating_format',
    'seating_next',
])]
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    /**
     * Register the next global batch and attach the given courses.
     *
     * @param  list<int>|int|null  $courseIds
     */
    public static function createNext(array|int|null $courseIds = null, ?string $name = null): static
    {
        $ids = self::normalizeCourseIds($courseIds);
        $number = ((int) static::query()->max('number')) + 1;

        $batch = static::query()->create([
            'number' => $number,
            'name' => $name !== null && $name !== '' ? $name : "Batch {$number}",
            'seating_format' => SeatingNumber::defaultFormat(),
            'seating_next' => 1,
        ]);

        if ($ids !== []) {
            $batch->courses()->sync($ids);
        }

        return $batch->load('courses');
    }

    /**
     * @return BelongsToMany<Course, $this>
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)->withTimestamps()->orderBy('title');
    }

    /**
     * @return HasMany<Certificate, $this>
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * @return HasMany<StudentProfile, $this>
     */
    public function studentProfiles(): HasMany
    {
        return $this->hasMany(StudentProfile::class);
    }

    /**
     * @return HasMany<AttendanceRecord, $this>
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * @return list<int>
     */
    public function courseIds(): array
    {
        if ($this->relationLoaded('courses')) {
            return $this->courses->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return $this->courses()->pluck('courses.id')->map(fn ($id) => (int) $id)->all();
    }

    public function isTaughtBy(User $user): bool
    {
        $courses = $this->relationLoaded('courses')
            ? $this->courses
            : $this->courses()->get(['courses.id', 'courses.instructor_id']);

        return $courses->contains(fn (Course $course) => $course->isTaughtBy($user));
    }

    /**
     * @param  list<int>|int|null  $courseIds
     * @return list<int>
     */
    public static function normalizeCourseIds(array|int|null $courseIds): array
    {
        if ($courseIds === null) {
            return [];
        }

        $ids = is_array($courseIds) ? $courseIds : [$courseIds];

        return collect($ids)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Course>
     */
    public function orderedCourses(): Collection
    {
        return $this->relationLoaded('courses')
            ? $this->courses->sortBy('title')->values()
            : $this->courses()->orderBy('title')->get();
    }
}
