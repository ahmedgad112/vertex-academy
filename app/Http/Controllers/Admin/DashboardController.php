<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminOverviewPresenter;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $payload = AdminOverviewPresenter::toArray();

        return Inertia::render('Admin/Dashboard', [
            'stats' => $payload['stats'],
            'flow' => $payload['flow'],
            'recentActivity' => $payload['recent_activity'],
            'quickLinks' => $payload['quick_links'],
            'recentEnrollments' => $payload['recent_enrollments'],
            'site' => $payload['site'],
        ]);
    }
}
