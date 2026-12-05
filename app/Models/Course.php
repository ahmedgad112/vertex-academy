<?php

namespace App\Models;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'instructor_id',
    'program_id',
    'title',
    'slug',
    'summary',
    'description',
    'type',
    'status',
    'price_cents',
    'currency',
    'duration_hours',
    'capacity',
    'starts_at',
    'ends_at',
    'level',
    'thumbnail_path',
    'published_at',
])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CourseType::class,
            'status' => CourseStatus::class,
            'price_cents' => 'integer',
            'duration_hours' => 'integer',
            'capacity' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'published_at' => 'datetime',
        ];
    }

    /**
     * New courses are running (published) unless stated otherwise.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'published',
    ];

    /**
     * Mark every running course whose end date has passed as ended.
     *
     * @return int The number of courses that were closed.
     */
    public static function closeEnded(): int
    {
        return static::query()
            ->where('status', CourseStatus::Published)
            ->whereNotNull('ends_at')
            ->whereDate('ends_at', '<', today())
            ->update(['status' => CourseStatus::Ended]);
    }

    public function hasAvailableSeats(): bool
    {
        if ($this->capacity === null) {
            return true;
        }

        return $this->enrollments()
            ->where('status', '!=', EnrollmentStatus::Cancelled)
            ->count() < $this->capacity;
    }

    protected static function booted(): void
    {
        static::creating(function (Course $course): void {
            if (blank($course->slug)) {
                $course->slug = static::uniqueSlugFor($course->title);
            }
        });

        static::saved(function (Course $course): void {
            if ($course->instructor_id) {
                $course->instructors()->syncWithoutDetaching([$course->instructor_id]);
            }
        });
    }

    public static function uniqueSlugFor(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 1;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * The program the course belongs to; the school comes through the program.
     *
     * @return BelongsTo<Program, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * Every instructor teaching the course (the lead instructor included).
     *
     * @return BelongsToMany<User, $this>
     */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructor')->withTimestamps();
    }

    public function isTaughtBy(User $user): bool
    {
        return $this->instructors()->whereKey($user->id)->exists();
    }

    /**
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopeTaughtBy(Builder $query, int $userId): Builder
    {
        return $query->whereHas('instructors', fn (Builder $instructors) => $instructors->whereKey($userId));
    }

    /**
     * Replace the teaching staff. The first id becomes the lead instructor.
     *
     * @param  list<int>  $instructorIds
     */
    public function assignInstructors(array $instructorIds): void
    {
        $instructorIds = array_values(array_unique($instructorIds));

        $this->forceFill(['instructor_id' => $instructorIds[0]])->save();
        $this->instructors()->sync($instructorIds);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return BelongsToMany<Batch, $this>
     */
    public function batches(): BelongsToMany
    {
        return $this->belongsToMany(Batch::class)->withTimestamps()->orderBy('number')->orderBy('batches.id');
    }

    /**
     * @return HasMany<CourseWeek, $this>
     */
    public function weeks(): HasMany
    {
        return $this->hasMany(CourseWeek::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Remove the stored files of every material in the course.
     */
    public function purgeContentFiles(): void
    {
        $this->weeks()->get()->each(fn (CourseWeek $week) => $week->purgeFiles());
    }

    /**
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', CourseStatus::Published);
    }

    public function isFree(): bool
    {
        return $this->type === CourseType::Free;
    }

    public function requiresPayment(): bool
    {
        return $this->type->requiresPayment();
    }

    public function priceLabel(): string
    {
        if ($this->isFree() || $this->price_cents <= 0) {
            return __('course.price.free');
        }

        return strtoupper($this->currency).' '.number_format($this->price_cents / 100, 2);
    }

    public function imageUrl(): ?string
    {
        if (! $this->thumbnail_path) {
            return null;
        }

        return asset('storage/'.$this->thumbnail_path);
    }
}
