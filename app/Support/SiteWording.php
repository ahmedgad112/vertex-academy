<?php

namespace App\Support;

use App\Models\SiteContent;
use Illuminate\Support\Facades\Cache;

/**
 * Admin overrides for the public website wording that lives in lang/en.json and lang/ar.json.
 * An override wins over the file; clearing it brings the original wording back.
 */
class SiteWording
{
    private const KEY_PREFIX = 'wording.';

    private const CACHE_KEY = 'site-wording';

    /**
     * Translation key prefixes that belong to the public website, with their admin group.
     *
     * @var array<string, string>
     */
    public const GROUPS = [
        'brand.' => 'brand',
        'nav.' => 'navigation',
        'footer.' => 'footer',
        'home.' => 'home',
        'site.' => 'pages',
        'courses.' => 'courses',
        'course.card.' => 'courses',
    ];

    /**
     * @return array<string, string>
     */
    public static function overrides(string $locale): array
    {
        $column = $locale === 'ar' ? 'value_ar' : 'value_en';

        return collect(self::stored())
            ->map(fn (array $pair) => $pair[$column] ?? null)
            ->filter(fn (?string $value) => filled($value))
            ->all();
    }

    /**
     * Every editable key with its original and current wording in both languages.
     *
     * @return list<array{key: string, group: string, default_en: string, default_ar: string, en: ?string, ar: ?string}>
     */
    public static function forAdmin(): array
    {
        $english = self::fileTranslations('en');
        $arabic = self::fileTranslations('ar');
        $stored = self::stored();

        return collect($english)
            ->keys()
            ->merge(array_keys($arabic))
            ->unique()
            ->filter(fn (string $key) => self::groupFor($key) !== null)
            ->sort()
            ->map(fn (string $key) => [
                'key' => $key,
                'group' => self::groupFor($key),
                'default_en' => (string) ($english[$key] ?? ''),
                'default_ar' => (string) ($arabic[$key] ?? ''),
                'en' => $stored[$key]['value_en'] ?? null,
                'ar' => $stored[$key]['value_ar'] ?? null,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<array{key: string, en: ?string, ar: ?string}>  $entries
     */
    public static function save(array $entries): int
    {
        $english = self::fileTranslations('en');
        $arabic = self::fileTranslations('ar');
        $changed = 0;

        foreach ($entries as $entry) {
            $key = $entry['key'];
            if (self::groupFor($key) === null) {
                continue;
            }

            // Storing the original wording again is the same as having no override.
            $en = filled($entry['en'] ?? null) && $entry['en'] !== ($english[$key] ?? null) ? $entry['en'] : null;
            $ar = filled($entry['ar'] ?? null) && $entry['ar'] !== ($arabic[$key] ?? null) ? $entry['ar'] : null;

            if ($en === null && $ar === null) {
                $changed += SiteContent::query()->where('key', self::KEY_PREFIX.$key)->delete();

                continue;
            }

            SiteContent::query()->updateOrCreate(['key' => self::KEY_PREFIX.$key], ['value_en' => $en, 'value_ar' => $ar]);
            $changed++;
        }

        Cache::forget(self::CACHE_KEY);

        return $changed;
    }

    public static function groupFor(string $key): ?string
    {
        foreach (self::GROUPS as $prefix => $group) {
            if (str_starts_with($key, $prefix)) {
                return $group;
            }
        }

        return null;
    }

    /**
     * @return array<string, array{value_en: ?string, value_ar: ?string}>
     */
    private static function stored(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => SiteContent::query()
            ->where('key', 'like', self::KEY_PREFIX.'%')
            ->get(['key', 'value_en', 'value_ar'])
            ->mapWithKeys(fn (SiteContent $row) => [
                substr($row->key, strlen(self::KEY_PREFIX)) => ['value_en' => $row->value_en, 'value_ar' => $row->value_ar],
            ])
            ->all());
    }

    /**
     * @return array<string, string>
     */
    private static function fileTranslations(string $locale): array
    {
        $path = lang_path("{$locale}.json");
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($decoded) ? $decoded : [];
    }
}
