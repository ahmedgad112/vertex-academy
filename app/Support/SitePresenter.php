<?php

namespace App\Support;

use App\Enums\SiteSection;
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
            'trainings' => self::items(SiteSection::TrainingPrograms, $locale),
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
            'shortCourses' => self::items(SiteSection::ShortCourses, $locale),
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
     * @return list<array<string, mixed>>
     */
    public static function certifications(string $locale): array
    {
        return SiteItem::query()
            ->inSection(SiteSection::CertificationPrograms)
            ->published()
            ->with(['children' => fn ($query) => $query->where('is_published', true)])
            ->get()
            ->map(fn (SiteItem $item) => [
                ...$item->toPublicArray($locale),
                'waves' => $item->children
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
        return SiteItem::query()
            ->inSection(SiteSection::Schools)
            ->published()
            ->with(['children' => fn ($query) => $query->where('is_published', true)])
            ->get()
            ->map(fn (SiteItem $school) => self::school($school, $locale))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function school(SiteItem $school, string $locale): array
    {
        $divisions = $school->relationLoaded('children')
            ? $school->children
            : $school->children()->where('is_published', true)->get();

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
