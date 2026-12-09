<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\CoursePresenter;
use App\Support\SitePresenter;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $courses = Course::query()
            ->published()
            ->with(['instructor', 'program.school'])
            ->withCount('enrollments')
            ->latest('published_at')
            ->get()
            ->map(fn (Course $course) => CoursePresenter::toArray($course))
            ->values()
            ->all();

        return Inertia::render('Home', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'site' => SitePresenter::home(app()->getLocale()),
            'courses' => $courses,
        ]);
    }
}
