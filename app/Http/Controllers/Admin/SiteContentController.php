<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\SiteSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSeatingSettingsRequest;
use App\Http\Requests\Admin\UpdateSiteTextsRequest;
use App\Models\Batch;
use App\Models\SiteContent;
use App\Models\SiteItem;
use App\Support\ActivityLogger;
use App\Support\SeatingNumber;
use App\Support\SitePhotos;
use App\Support\SiteTexts;
use App\Support\SiteWording;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SiteContentController extends Controller
{
    public function index(): Response
    {
        $counts = SiteItem::query()
            ->selectRaw('section, count(*) as total, sum(case when is_published then 1 else 0 end) as published')
            ->groupBy('section')
            ->get()
            ->keyBy(fn (SiteItem $row) => $row->getRawOriginal('section'));

        return Inertia::render('Admin/Site/Index', [
            'sections' => collect(SiteSection::cases())->map(fn (SiteSection $section) => [
                'value' => $section->value,
                'label' => $section->label(),
                'description' => $section->description(),
                'count' => (int) ($counts[$section->value]->total ?? 0),
                'published' => (int) ($counts[$section->value]->published ?? 0),
                'retired' => $section->isRetired() || $section->pageRoute() === null,
                'page' => $section->pageRoute(),
                'page_url' => $section->pageRoute() ? route($section->pageRoute()) : null,
            ])->all(),
        ]);
    }

    /**
     * Text keys contain dots, which clash with validation wildcards, so the form uses "__" instead.
     */
    public function editTexts(): Response
    {
        return Inertia::render('Admin/Site/Texts', [
            'groups' => SiteTexts::forAdmin(),
        ]);
    }

    public function updateTexts(UpdateSiteTextsRequest $request): RedirectResponse
    {
        $texts = collect($request->validated('texts'))
            ->mapWithKeys(fn (array $value, string $key) => [str_replace('__', '.', $key) => $value])
            ->all();

        SiteTexts::save($texts);

        ActivityLogger::record(
            ActivityAction::SiteTextsUpdated,
            'texts',
            'site_texts',
            __('admin.activity.target.page_texts'),
            ['keys' => array_keys($texts)],
        );

        return redirect()
            ->route('admin.site.texts.edit')
            ->with('success', __('admin.site.flash.texts_saved'));
    }

    public function editPhotos(): Response
    {
        return Inertia::render('Admin/Site/Photos', [
            'photos' => SitePhotos::forAdmin(),
        ]);
    }

    public function updatePhoto(Request $request, string $slot): RedirectResponse
    {
        abort_unless(array_key_exists($slot, SitePhotos::SLOTS), 404);

        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240']]);

        SitePhotos::replace($slot, $request->file('image'));

        return back()->with('success', __('admin.photos.flash.saved'));
    }

    public function resetPhoto(string $slot): RedirectResponse
    {
        abort_unless(array_key_exists($slot, SitePhotos::SLOTS), 404);

        SitePhotos::reset($slot);

        return back()->with('success', __('admin.photos.flash.reset'));
    }

    public function editWording(): Response
    {
        return Inertia::render('Admin/Site/Wording', [
            'entries' => SiteWording::forAdmin(),
        ]);
    }

    public function updateWording(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entries' => ['required', 'array', 'max:500'],
            'entries.*.key' => ['required', 'string', 'max:191'],
            'entries.*.en' => ['nullable', 'string', 'max:5000'],
            'entries.*.ar' => ['nullable', 'string', 'max:5000'],
        ]);

        SiteWording::save($validated['entries']);

        ActivityLogger::record(
            ActivityAction::SiteTextsUpdated,
            'texts',
            'site_wording',
            __('admin.wording.title'),
            ['keys' => collect($validated['entries'])->pluck('key')->all()],
        );

        return back()->with('success', __('admin.wording.flash.saved'));
    }

    public function editSeating(): Response
    {
        $defaultFormat = SeatingNumber::defaultFormat();

        $batches = Batch::query()
            ->orderBy('number')
            ->get(['id', 'number', 'name', 'seating_format', 'seating_next'])
            ->map(function (Batch $batch) use ($defaultFormat) {
                $format = filled($batch->seating_format)
                    ? (string) $batch->seating_format
                    : $defaultFormat;
                $next = max(1, (int) ($batch->seating_next ?: 1));

                return [
                    'id' => $batch->id,
                    'number' => $batch->number,
                    'name' => $batch->name,
                    'seating_format' => $format,
                    'seating_next' => $next,
                    'preview' => SeatingNumber::preview($format, $batch, $next),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Admin/Site/Seating', [
            'defaultFormat' => $defaultFormat,
            'defaultPreview' => SeatingNumber::preview($defaultFormat, 1, 1),
            'tokens' => SeatingNumber::tokens(),
            'batches' => $batches,
        ]);
    }

    public function updateSeating(UpdateSeatingSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $now = now();

            SiteContent::query()->updateOrCreate(
                ['key' => SeatingNumber::SITE_DEFAULT_KEY],
                [
                    'value_en' => $validated['default_format'],
                    'value_ar' => $validated['default_format'],
                    'updated_at' => $now,
                ],
            );

            foreach ($validated['batches'] ?? [] as $row) {
                Batch::query()->whereKey($row['id'])->update([
                    'seating_format' => $row['seating_format'],
                    'seating_next' => (int) $row['seating_next'],
                ]);
            }
        });

        ActivityLogger::record(
            ActivityAction::SiteTextsUpdated,
            'settings',
            'seating_numbers',
            __('admin.site.seating.target_label'),
            [
                'default_format' => $validated['default_format'],
                'batches' => count($validated['batches'] ?? []),
            ],
        );

        return redirect()
            ->route('admin.site.seating.edit')
            ->with('success', __('admin.site.seating.flash.saved'));
    }
}
