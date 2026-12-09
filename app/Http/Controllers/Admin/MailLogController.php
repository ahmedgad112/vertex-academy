<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every email the site sent: codes, password resets, admin emails and replies.
 */
class MailLogController extends Controller
{
    private const PER_PAGE = 50;

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([MailLog::SENT, MailLog::FAILED])],
            'type' => ['nullable', 'string', 'max:100'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $stuckBefore = now()->subMinutes(MailLog::STUCK_MINUTES);

        $logs = MailLog::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('to_email', 'like', '%'.$search.'%')
                ->orWhere('to_name', 'like', '%'.$search.'%')
                ->orWhere('subject', 'like', '%'.$search.'%')))
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when(($filters['status'] ?? null) === MailLog::SENT, fn ($query) => $query->where('status', MailLog::SENT))
            ->when(($filters['status'] ?? null) === MailLog::FAILED, fn ($query) => $query->where('status', '!=', MailLog::SENT)->where('created_at', '<', $stuckBefore))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (MailLog $log) => [
                'id' => $log->id,
                'to_email' => $log->to_email,
                'to_name' => $log->to_name,
                'subject' => $log->subject,
                'type' => $log->type,
                'status' => $log->displayStatus(),
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/MailLog/Index', [
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'status' => $filters['status'] ?? '',
                'type' => $filters['type'] ?? '',
            ],
            'types' => MailLog::query()->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
            'stats' => [
                'today' => MailLog::query()->where('created_at', '>=', now()->startOfDay())->count(),
                'total' => MailLog::query()->count(),
                'failed' => MailLog::query()->where('status', '!=', MailLog::SENT)->where('created_at', '<', $stuckBefore)->count(),
            ],
        ]);
    }
}
