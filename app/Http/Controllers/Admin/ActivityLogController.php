<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\ActivityLogBackfill;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(): Response
    {
        // Recover history that happened before logging was wired up.
        ActivityLogBackfill::run(onlyIfEmpty: true);

        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->latest('id')
            ->limit(250)
            ->get()
            ->map(fn (ActivityLog $log) => $log->toAdminArray())
            ->all();

        return Inertia::render('Admin/ActivityLogs/Index', [
            'logs' => $logs,
        ]);
    }
}
