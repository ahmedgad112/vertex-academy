<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SitePresenter;
use App\Support\SiteTexts;
use Inertia\Inertia;
use Inertia\Response;

class SchoolController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Schools/Index', [
            'site' => SitePresenter::programs(app()->getLocale()),
            'canLogin' => true,
            'canRegister' => true,
        ]);
    }

    public function show(string $school): Response
    {
        $selected = School::query()
            ->published()
            ->where('slug', $school)
            ->firstOrFail();

        $locale = app()->getLocale();

        return Inertia::render('Schools/Show', [
            'school' => SitePresenter::school($selected, $locale),
            'texts' => SiteTexts::forLocale($locale),
            'canLogin' => true,
            'canRegister' => true,
        ]);
    }
}
