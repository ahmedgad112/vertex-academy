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
     * Everything the home page needs: the news bar and a preview of the schools.
     *
     * @return array<string, mixed>
     */
    public static function home(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'news' => self::items(SiteSection::News, $locale),
            'schools' => self::schools($locale),
        ];
    }

    /**
     * The about page: who we are, objectives, mission, vision, recognition and partners.
     *
     * @return array<string, mixed>
     */
    public static function about(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'objectives' => self::items(SiteSection::CoreObjectives, $locale),
            'missionPoints' => self::items(SiteSection::MissionPoints, $locale),
            'recognitions' => self::items(SiteSection::Recognitions, $locale),
            'partners' => self::items(SiteSection::Partners, $locale),
        ];
    }

    /**
     * The leadership page: leaders' messages and the advisory board.
     *
     * @return array<string, mixed>
     */
    public static function leadership(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'leaders' => self::items(SiteSection::Leadership, $locale),
            'advisors' => self::items(SiteSection::AdvisoryBoard, $locale),
        ];
    }

    /**
     * The previous experiences page: certification and training programs.
     *
     * @return array<string, mixed>
     */
    public static function experience(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'certifications' => self::certifications($locale),
            'trainings' => self::programsOfKind(ProgramKind::Training, $locale),
        ];
    }

    /**
     * The latest news page.
     *
     * @return array<string, mixed>
     */
    public static function news(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'news' => self::items(SiteSection::News, $locale),
        ];
    }

    /**
     * The free webinars page.
     *
     * @return array<string, mixed>
     */
    public static function webinars(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'webinars' => self::items(SiteSection::Webinars, $locale),
        ];
    }

    /**
     * The contact page.
     *
     * @return array<string, mixed>
     */
    public static function contact(string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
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
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    /**
     * One leadership or advisory member with the rest of their group for "more people" links.
     *
     * @return array{texts: array<string, string>, person: array<string, mixed>, others: list<array<string, mixed>>}
     */
    public static function person(SiteItem $person, string $locale): array
    {
        return [
            'texts' => SiteTexts::forLocale($locale),
            'person' => [...$person->toPublicArray($locale), 'section' => $person->section->value],
            'others' => SiteItem::query()
                ->inSection($person->section)
                ->published()
                ->whereKeyNot($person->getKey())
                ->get()
                ->map(fn (SiteItem $item) => $item->toPublicArray($locale))
                ->all(),
        ];
    }

    /**
     * Published FAQ entries grouped by their (optional) category, in admin order.
     *
     * @return array{texts: array<string, string>, groups: list<array{category: ?string, questions: list<array<string, mixed>>}>}
     */
    public static function faq(string $locale): array
    {
        $groups = collect(self::items(SiteSection::Faq, $locale))
            ->groupBy(fn (array $item) => trim((string) $item['subtitle']))
            ->map(fn ($questions, string $category) => [
                'category' => $category !== '' ? $category : null,
                'questions' => $questions->values()->all(),
            ])
            ->values()
            ->all();

        return [
            'texts' => SiteTexts::forLocale($locale),
            'groups' => $groups,
        ];
    }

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
