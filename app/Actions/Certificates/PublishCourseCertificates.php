<?php

namespace App\Actions\Certificates;

use App\Models\Certificate;
use App\Models\Course;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PublishCourseCertificates
{
    /**
     * Publish selected course certificates so students can view and download them.
     *
     * @param  list<int>  $userIds
     * @return Collection<int, Certificate>
     */
    public function handle(Course $course, array $userIds): Collection
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));

        if ($userIds === []) {
            return new Collection;
        }

        return DB::transaction(function () use ($course, $userIds) {
            Certificate::query()
                ->where('course_id', $course->id)
                ->whereIn('user_id', $userIds)
                ->whereNull('published_at')
                ->update([
                    'published_at' => now(),
                    'show_on_graduates' => true,
                ]);

            // Already-published certificates still become visible on the graduates directory.
            Certificate::query()
                ->where('course_id', $course->id)
                ->whereIn('user_id', $userIds)
                ->whereNotNull('published_at')
                ->update([
                    'show_on_graduates' => true,
                ]);

            return Certificate::query()
                ->with(['user:id,name', 'course:id,title'])
                ->where('course_id', $course->id)
                ->whereIn('user_id', $userIds)
                ->orderBy('id')
                ->get();
        });
    }
}
