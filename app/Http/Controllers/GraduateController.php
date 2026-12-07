<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\GraduatesPresenter;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class GraduateController extends Controller
{
    /**
     * Public graduates directory grouped by course.
     */
    public function index(): Response
    {
        return Inertia::render('Public/Graduates/Index', [
            'courseGroups' => GraduatesPresenter::groupedByCourse(),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }

    /**
     * Public graduate profile opened by certificate QR codes.
     * Shows only the learner's name — no affiliation, courses, certificates, or contact details.
     */
    public function show(string $token): Response
    {
        $student = User::query()
            ->where('certificate_token', $token)
            ->firstOrFail(['id', 'name', 'certificate_token']);

        return Inertia::render('Public/Graduates/Show', [
            'graduate' => [
                'name' => $student->name,
            ],
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }
}
