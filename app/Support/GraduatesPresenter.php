<?php

namespace App\Support;

use App\Models\Certificate;
use Illuminate\Support\Collection;

class GraduatesPresenter
{
    /**
     * Public alumni directory: graduates with published certificates, grouped by course.
     *
     * @return list<array{course_id: int, course_title: string, course_slug: string|null, graduates: list<array{name: string, affiliation: string|null, photo_url: string|null, profile_url: string, token: string}>}>
     */
    public static function groupedByCourse(): array
    {
        $certificates = Certificate::query()
            ->visibleOnGraduates()
            ->with([
                'course:id,title,slug',
                'user:id,name,certificate_token',
                'user.studentProfile:id,user_id,affiliation',
            ])
            ->whereNotNull('course_id')
            ->orderBy('course_id')
            ->orderBy('id')
            ->get();

        /** @var Collection<string, Collection<int, Certificate>> $grouped */
        $grouped = $certificates
            ->unique(fn (Certificate $certificate) => $certificate->course_id.'-'.$certificate->user_id)
            ->groupBy(fn (Certificate $certificate) => (string) $certificate->course_id);

        return $grouped
            ->map(function (Collection $items) {
                /** @var Certificate $first */
                $first = $items->first();
                $course = $first->course;

                if ($course === null) {
                    return null;
                }

                $graduates = $items
                    ->sortBy(fn (Certificate $certificate) => mb_strtolower($certificate->user?->name ?? ''))
                    ->values()
                    ->map(function (Certificate $certificate) {
                        $user = $certificate->user;
                        $token = $user?->ensureCertificateToken();

                        return [
                            'name' => $user?->name ?? '—',
                            'affiliation' => $user?->studentProfile?->affiliation,
                            'photo_url' => $user?->photoUrl(),
                            'profile_url' => $token ? route('graduates.show', $token) : null,
                            'token' => $token,
                        ];
                    })
                    ->filter(fn (array $graduate) => $graduate['token'] !== null)
                    ->values()
                    ->all();

                if ($graduates === []) {
                    return null;
                }

                return [
                    'course_id' => $course->id,
                    'course_title' => $course->title,
                    'course_slug' => $course->slug,
                    'graduates' => $graduates,
                ];
            })
            ->filter()
            ->sortBy(fn (array $group) => mb_strtolower($group['course_title']))
            ->values()
            ->all();
    }
}
