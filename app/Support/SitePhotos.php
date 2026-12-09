<?php

namespace App\Support;

use App\Models\SiteContent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Photos of the public pages (banners, hero, track cards). Each slot has a stock default in
 * public/images/site; admins can upload a replacement, stored as a site_contents row.
 */
class SitePhotos
{
    private const KEY_PREFIX = 'photo.';

    private const CACHE_KEY = 'site-photos';

    private const DISK = 'uploads';

    /**
     * Slot => [admin group, default path]. Groups follow the public pages.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const SLOTS = [
        'home_hero' => ['home', '/images/site/home-hero.jpg'],
        'home_about' => ['home', '/images/site/about.jpg'],
        'home_contact' => ['home', '/images/site/consult.jpg'],
        'track_1' => ['tracks', '/images/site/consult.jpg'],
        'track_2' => ['tracks', '/images/site/dental.jpg'],
        'track_3' => ['tracks', '/images/site/pharmacy.jpg'],
        'track_4' => ['tracks', '/images/site/nursing.jpg'],
        'track_5' => ['tracks', '/images/site/lab.jpg'],
        'track_6' => ['tracks', '/images/site/surgery.jpg'],
        'about_banner' => ['about', '/images/site/about.jpg'],
        'about_story' => ['about', '/images/site/about.jpg'],
        'about_mission' => ['about', '/images/site/learning.jpg'],
        'about_vision' => ['about', '/images/site/lab.jpg'],
        'leadership_banner' => ['banners', '/images/site/consult.jpg'],
        'schools_banner' => ['banners', '/images/site/surgery.jpg'],
        'school_default' => ['banners', '/images/site/surgery.jpg'],
        'courses_banner' => ['banners', '/images/site/learning.jpg'],
        'webinars_banner' => ['banners', '/images/site/learning.jpg'],
        'experience_banner' => ['banners', '/images/site/surgery.jpg'],
        'news_banner' => ['banners', '/images/site/lab.jpg'],
        'graduates_banner' => ['banners', '/images/site/about.jpg'],
        'faq_banner' => ['banners', '/images/site/consult.jpg'],
        'contact_banner' => ['banners', '/images/site/consult.jpg'],
        'auth_side' => ['auth', '/images/site/auth-side.jpg'],
    ];

    /**
     * Every slot resolved to the URL the website should show.
     *
     * @return array<string, string>
     */
    public static function resolved(): array
    {
        $uploaded = Cache::rememberForever(self::CACHE_KEY, fn (): array => SiteContent::query()
            ->where('key', 'like', self::KEY_PREFIX.'%')
            ->pluck('value_en', 'key')
            ->filter()
            ->mapWithKeys(fn (string $path, string $key) => [substr($key, strlen(self::KEY_PREFIX)) => $path])
            ->all());

        return collect(self::SLOTS)
            ->mapWithKeys(fn (array $slot, string $key) => [
                $key => isset($uploaded[$key]) ? Storage::disk(self::DISK)->url($uploaded[$key]) : $slot[1],
            ])
            ->all();
    }

    /**
     * @return list<array{key: string, group: string, url: string, default_url: string, customized: bool}>
     */
    public static function forAdmin(): array
    {
        $resolved = self::resolved();

        return collect(self::SLOTS)
            ->map(fn (array $slot, string $key) => [
                'key' => $key,
                'group' => $slot[0],
                'url' => $resolved[$key],
                'default_url' => $slot[1],
                'customized' => $resolved[$key] !== $slot[1],
            ])
            ->values()
            ->all();
    }

    public static function replace(string $slot, UploadedFile $file): void
    {
        self::reset($slot);

        SiteContent::query()->updateOrCreate(
            ['key' => self::KEY_PREFIX.$slot],
            ['value_en' => $file->store('site-photos', self::DISK), 'value_ar' => null],
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Go back to the stock photo and delete the uploaded file.
     */
    public static function reset(string $slot): void
    {
        $row = SiteContent::query()->where('key', self::KEY_PREFIX.$slot)->first();

        if ($row !== null) {
            if (filled($row->value_en)) {
                Storage::disk(self::DISK)->delete($row->value_en);
            }
            $row->delete();
        }

        Cache::forget(self::CACHE_KEY);
    }
}
