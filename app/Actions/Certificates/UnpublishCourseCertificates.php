<?php

namespace App\Actions\Certificates;

use App\Models\Certificate;
use App\Models\Course;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UnpublishCourseCertificates
{
    /**
     * Hide selected published course certificates from learners and the public profile.
     * Only clears published_at / show_on_graduates on this course's certificates.
     * Enrollments and other courses are left untouched.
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
            $ids = Certificate::query()
                ->where('course_id', $course->id)
                ->whereIn('user_id', $userIds)
                ->whereNotNull('published_at')
                ->pluck('id')
                ->all();

            if ($ids === []) {
                return new Collection;
            }

            Certificate::query()
                ->whereIn('id', $ids)
                ->update([
                    'published_at' => null,
                    'show_on_graduates' => false,
                ]);

            return Certificate::query()
                ->with(['user:id,name', 'course:id,title'])
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->get();
        });
    }
}
