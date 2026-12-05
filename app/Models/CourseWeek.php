<?php

namespace App\Models;

use Database\Factories\CourseWeekFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['course_id', 'instructor_id', 'title', 'description', 'position'])]
class CourseWeek extends Model
{
    /** @use HasFactory<CourseWeekFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * The instructor who created the week and is the only one who can see
     * or change what is inside it.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * @return HasMany<Lecture, $this>
     */
    public function lectures(): HasMany
    {
        return $this->hasMany(Lecture::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Remove the stored files of every material inside this week.
     */
    public function purgeFiles(): void
    {
        $this->lectures()->get()->each(fn (Lecture $lecture) => $lecture->purgeFiles());
    }
}
