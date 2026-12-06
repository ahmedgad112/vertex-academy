<?php

namespace App\Support;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;

class CourseCertificatesPresenter
{
    /**
     * Payload for the course certificate generate/publish panel.
     *
     * @return array{batches: list<array{id: int, name: string, students: int, certificates: int, published_certificates: int}>, courseCertificates: list<array{id: int, user_id: int, name: string|null, email: string|null, batch: string|null, serial: string, published: bool, published_at: string|null}>, issuedCount: int, studentsCount: int}
     */
    public static function forCourse(Course $course): array
    {
        $courseCertificates = Certificate::query()
            ->with(['user:id,name,email', 'batch:id,name,number'])
            ->where('course_id', $course->id)
            ->orderBy('batch_id')
            ->orderBy('id')
            ->get();

        $batches = $course->batches()
            ->withCount('studentProfiles')
            ->orderBy('number')
            ->get()
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'students' => $batch->student_profiles_count,
                'certificates' => Certificate::query()->where('batch_id', $batch->id)->count(),
                'published_certificates' => Certificate::query()
                    ->where('batch_id', $batch->id)
                    ->published()
                    ->count(),
            ])
            ->values()
            ->all();

        $studentsCount = Enrollment::query()->where('course_id', $course->id)->count();

        return [
            'batches' => $batches,
            'courseCertificates' => $courseCertificates
                ->map(fn (Certificate $certificate) => [
                    'id' => $certificate->id,
                    'user_id' => $certificate->user_id,
                    'name' => $certificate->user?->name,
                    'email' => $certificate->user?->email,
                    'batch' => $certificate->batch?->name,
                    'serial' => $certificate->serial,
                    'published' => $certificate->isPublished(),
                    'published_at' => $certificate->published_at?->toDateString(),
                    'show_on_graduates' => (bool) $certificate->show_on_graduates,
                ])
                ->values()
                ->all(),
            'issuedCount' => $courseCertificates->count(),
            'studentsCount' => $studentsCount,
        ];
    }
}
