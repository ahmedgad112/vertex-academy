<?php

namespace App\Actions\Certificates;

use App\Models\Certificate;
use App\Models\Course;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SetCourseCertificateGraduatesVisibility
{
    /**
     * Toggle whether selected learners appear on the public graduates directory and profile.
     *
     * @param  list<int>  $userIds
     * @return Collection<int, Certificate>
     */
    public function handle(Course $course, array $userIds, bool $showOnGraduates): Collection
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));

        if ($userIds === []) {
            return new Collection;
        }

        return DB::transaction(function () use ($course, $userIds, $showOnGraduates) {
            if ($showOnGraduates) {
                // Showing on graduates also publishes any still-draft certificates.
                Certificate::query()
                    ->where('course_id', $course->id)
                    ->whereIn('user_id', $userIds)
                    ->whereNull('published_at')
                    ->update([
                        'published_at' => now(),
                        'show_on_graduates' => true,
                    ]);

                Certificate::query()
                    ->where('course_id', $course->id)
                    ->whereIn('user_id', $userIds)
                    ->whereNotNull('published_at')
                    ->update(['show_on_graduates' => true]);
            } else {
                Certificate::query()
                    ->where('course_id', $course->id)
                    ->whereIn('user_id', $userIds)
                    ->update(['show_on_graduates' => false]);
            }

            return Certificate::query()
                ->with(['user:id,name', 'course:id,title'])
                ->where('course_id', $course->id)
                ->whereIn('user_id', $userIds)
                ->orderBy('id')
                ->get();
        });
    }
}
