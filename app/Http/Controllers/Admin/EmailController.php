<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminEmail;
use App\Models\User;
use App\Support\AdminEmailSender;
use BackedEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

use function Illuminate\Support\defer;

/**
 * Lets admins write an email and send it to chosen users or whole groups, with a history of what was sent.
 */
class EmailController extends Controller
{
    /** Largest message body, in characters. */
    public const MAX_BODY = 10000;

    public function index(): Response
    {
        return Inertia::render('Admin/Emails/Index', [
            'groupCounts' => AdminEmailSender::groupCounts(),
            'history' => AdminEmail::query()
                ->with('sender:id,name')
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (AdminEmail $email) => [
                    'id' => $email->id,
                    'subject' => $email->subject,
                    'body' => $email->body,
                    'audience' => $email->audience,
                    'recipient_count' => $email->recipient_count,
                    'sent_count' => $email->sent_count,
                    'failed_count' => $email->failed_count,
                    'finished' => $email->finished_at !== null,
                    'sender' => $email->sender?->name,
                    'sent_at' => $email->created_at?->toIso8601String(),
                ]),
            'maxBody' => self::MAX_BODY,
        ]);
    }

    /**
     * Active users matching a name or email, for picking individual recipients.
     */
    public function recipients(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->where('is_active', true)
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'email', 'role']);

        return response()->json($users->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role instanceof BackedEnum ? $user->role->value : $user->role,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'audience' => ['required', 'string', Rule::in([...AdminEmailSender::GROUPS, AdminEmailSender::SELECTED])],
            'user_ids' => [Rule::requiredIf($request->input('audience') === AdminEmailSender::SELECTED), 'array', 'max:500'],
            'user_ids.*' => ['integer', 'distinct'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:'.self::MAX_BODY],
        ]);

        $recipientIds = AdminEmailSender::recipients($validated['audience'], $validated['user_ids'] ?? [])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($recipientIds === []) {
            return back()->withErrors(['audience' => __('admin.emails.no_recipients')]);
        }

        $email = AdminEmail::query()->create([
            'sender_id' => $request->user()->id,
            'subject' => $validated['subject'],
            'body' => $validated['body'],
            'audience' => $validated['audience'],
            'recipient_count' => count($recipientIds),
        ]);

        defer(fn () => AdminEmailSender::deliver($email, $recipientIds));

        return redirect()
            ->route('admin.emails.index')
            ->with('success', trans_choice('admin.emails.flash.queued', count($recipientIds), ['count' => count($recipientIds)]));
    }
}
