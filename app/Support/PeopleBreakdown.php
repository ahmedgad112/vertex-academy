<?php

namespace App\Support;

use App\Enums\InstructorRequestStatus;
use App\Models\InstructorProfile;
use App\Models\JobTitle;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who the academy's people are: counts of learners and accepted instructors
 * per nationality and per job title, for the reports page.
 */
class PeopleBreakdown
{
    /**
     * @return array{nationalities: list<array{key: string, label: string, learners: int, instructors: int, total: int}>, job_titles: list<array{key: string, label: string, learners: int, instructors: int, total: int}>, unknown_nationality: int}
     */
    public static function toArray(): array
    {
        $learnersByNationality = StudentProfile::query()
            ->whereNotNull('nationality')
            ->selectRaw('nationality as label_key, count(*) as total')
            ->groupBy('nationality')
            ->pluck('total', 'label_key');

        $instructorsByNationality = self::approvedInstructors()
            ->whereNotNull('nationality')
            ->selectRaw('nationality as label_key, count(*) as total')
            ->groupBy('nationality')
            ->pluck('total', 'label_key');

        $learnersByJob = StudentProfile::query()
            ->whereNotNull('job_title_id')
            ->selectRaw('job_title_id as label_key, count(*) as total')
            ->groupBy('job_title_id')
            ->pluck('total', 'label_key');

        $instructorsByJob = self::approvedInstructors()
            ->whereNotNull('job_title_id')
            ->selectRaw('job_title_id as label_key, count(*) as total')
            ->groupBy('job_title_id')
            ->pluck('total', 'label_key');

        $jobTitles = JobTitle::query()->whereIn('id', $learnersByJob->keys()->merge($instructorsByJob->keys())->unique())->get()->keyBy('id');

        return [
            'nationalities' => self::rows(
                $learnersByNationality,
                $instructorsByNationality,
                fn (string $name) => Countries::label($name) ?? $name,
            ),
            'job_titles' => self::rows(
                $learnersByJob,
                $instructorsByJob,
                fn (string $id) => $jobTitles->get((int) $id)?->label() ?? '—',
            ),
            'unknown_nationality' => StudentProfile::query()->whereNull('nationality')->count(),
        ];
    }

    /**
     * @return Builder<InstructorProfile>
     */
    private static function approvedInstructors()
    {
        return InstructorProfile::query()->where('status', InstructorRequestStatus::Approved);
    }

    /**
     * @param  Collection<string|int, int>  $learners
     * @param  Collection<string|int, int>  $instructors
     * @param  callable(string): string  $label
     * @return list<array{key: string, label: string, learners: int, instructors: int, total: int}>
     */
    private static function rows(Collection $learners, Collection $instructors, callable $label): array
    {
        return $learners->keys()
            ->merge($instructors->keys())
            ->unique()
            ->map(fn ($key) => [
                'key' => (string) $key,
                'label' => $label((string) $key),
                'learners' => (int) ($learners[$key] ?? 0),
                'instructors' => (int) ($instructors[$key] ?? 0),
                'total' => (int) ($learners[$key] ?? 0) + (int) ($instructors[$key] ?? 0),
            ])
            ->sortByDesc('total')
            ->values()
            ->all();
    }
}
