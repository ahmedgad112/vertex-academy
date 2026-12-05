<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SiteSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteTextsRequest;
use App\Models\SiteItem;
use App\Support\SiteTexts;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SiteContentController extends Controller
{
    public function index(): Response
    {
        $counts = SiteItem::query()
            ->selectRaw('section, count(*) as total')
            ->groupBy('section')
            ->pluck('total', 'section');

        return Inertia::render('Admin/Site/Index', [
            'sections' => collect(SiteSection::cases())->map(fn (SiteSection $section) => [
                'value' => $section->value,
                'label' => $section->label(),
                'description' => $section->description(),
                'count' => (int) ($counts[$section->value] ?? 0),
                'retired' => $section->isRetired(),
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

        return redirect()
            ->route('admin.site.texts.edit')
            ->with('success', 'Page texts saved.');
    }
}
