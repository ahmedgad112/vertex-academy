<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\ActivityLogBackfill;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    private const PER_PAGE = 50;

    /** @var list<string> */
    private const GROUPS = ['security', 'users', 'messages', 'learning', 'certificates', 'content'];

    public function index(Request $request): Response
    {
        // Recover history that happened before logging was wired up.
        ActivityLogBackfill::run(onlyIfEmpty: true);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'group' => ['nullable', Rule::in(self::GROUPS)],
            'action' => ['nullable', Rule::enum(ActivityAction::class)],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $groupActions = isset($filters['group'])
            ? array_map(fn (ActivityAction $action) => $action->value, array_filter(ActivityAction::cases(), fn (ActivityAction $action) => $action->group() === $filters['group']))
            : null;

        $logs = ActivityLog::query()
            ->with('user:id,name')
            ->when($groupActions !== null, fn ($query) => $query->whereIn('action', $groupActions))
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('target_label', 'like', '%'.$search.'%')
                ->orWhere('ip_address', 'like', '%'.$search.'%')
                ->orWhereHas('user', fn ($users) => $users->where('name', 'like', '%'.$search.'%'))))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (ActivityLog $log) => $log->toAdminArray());

        return Inertia::render('Admin/ActivityLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'group' => $filters['group'] ?? '',
                'action' => $filters['action'] ?? '',
            ],
            'groups' => self::GROUPS,
            'actions' => array_map(fn (ActivityAction $action) => [
                'value' => $action->value,
                'label' => $action->label(),
                'group' => $action->group(),
            ], ActivityAction::cases()),
        ]);
    }
}
