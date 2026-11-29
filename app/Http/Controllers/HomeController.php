<?php

namespace App\Http\Controllers;

use App\Support\SitePresenter;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'site' => SitePresenter::home(app()->getLocale()),
        ]);
    }
}
