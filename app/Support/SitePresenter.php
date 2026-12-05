<?php

namespace App\Support;

use App\Enums\ProgramKind;
use App\Enums\SiteSection;
use App\Models\Program;
use App\Models\School;
use App\Models\SiteItem;
use Illuminate\Support\Collection;

class SitePresenter
{
    /**
     * Everything the home page needs.
     *
     * @return array<string, mixed>
     */
    public static function home(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'news' => self::items(SiteSection::News, $locale),
            'objectives' => self::items(SiteSection::CoreObjectives, $locale),
            'missionPoints' => self::items(SiteSection::MissionPoints, $locale),
            'leaders' => self::items(SiteSection::Leadership, $locale),
            'advisors' => self::items(SiteSection::AdvisoryBoard, $locale),
            'certifications' => self::certifications($locale),
            'trainings' => self::programsOfKind(ProgramKind::Training, $locale),
            'recognitions' => self::items(SiteSection::Recognitions, $locale),
            'partners' => self::items(SiteSection::Partners, $locale),
            'schools' => self::schools($locale),
        ];
    }

    /**
     * Everything the programs pages need.
     *
     * @return array<string, mixed>
     */
    public static function programs(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'schools' => self::schools($locale),
            'shortCourses' => self::programsOfKind(ProgramKind::ShortCourse, $locale),
            'webinars' => self::items(SiteSection::Webinars, $locale),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function items(SiteSection $section, string $locale): array
    {
        return SiteItem::query()
            ->inSection($section)
            ->published()
            ->get()
            ->map(fn (SiteItem $item) => $item->toPublicArray($locale))
            ->all();
    }

    /**
     * Published programs of one kind (training programs, short courses).
     *
     * @return list<array<string, mixed>>
     */
    public static function programsOfKind(ProgramKind $kind, string $locale): array
    {
        return Program::query()
            ->where('kind', $kind->value)
            ->published()
            ->ordered()
            ->get()
            ->map(fn (Program $program) => $program->toPublicArray($locale))
            ->all();
    }

    /**
     * The certification programs with their waves. The waves are still site content rows that
     * hang under the row the program was copied from.
     *
     * @return list<array<string, mixed>>
     */
    public static function certifications(string $locale): array
    {
        return Program::query()
            ->where('kind', ProgramKind::Certification->value)
            ->published()
            ->ordered()
            ->with(['legacyItem.children' => fn ($query) => $query->where('is_published', true)])
            ->get()
            ->map(fn (Program $program) => [
                ...$program->toPublicArray($locale),
                'waves' => ($program->legacyItem?->children ?? collect())
                    ->map(fn (SiteItem $wave) => $wave->toPublicArray($locale))
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function schools(string $locale): array
    {
        return School::query()
            ->published()
            ->ordered()
            ->with(['legacyItem.children' => fn ($query) => $query->where('is_published', true)])
            ->get()
            ->map(fn (School $school) => self::school($school, $locale))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function school(School $school, string $locale): array
    {
        $divisions = $school->relationLoaded('legacyItem')
            ? ($school->legacyItem?->children ?? collect())
            : ($school->legacyItem?->children()->where('is_published', true)->get() ?? collect());

        return [
            ...$school->toPublicArray($locale),
            'divisions' => $divisions
                ->map(fn (SiteItem $division) => [
                    ...$division->toPublicArray($locale),
                    'diplomas' => self::lines($division->localized('body', $locale)),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return list<string>
     */
    private static function lines(?string $text): array
    {
        return Collection::make(preg_split('/\R/u', (string) $text) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
