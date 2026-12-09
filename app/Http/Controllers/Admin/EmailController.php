<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminEmail;
use App\Models\AdminEmailRecipient;
use App\Models\Course;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\AdminEmailSender;
use App\Support\EmailTemplates;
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

    /** Most users the picker lists (and can select) at once. */
    public const MAX_LISTED = 2000;

    public function index(): Response
    {
        return Inertia::render('Admin/Emails/Index', [
            'groupCounts' => AdminEmailSender::groupCounts(),
            'noPasswordCount' => User::query()->where('is_active', true)->whereNull('admin_password')->count(),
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
                    'resets_passwords' => $email->resets_passwords,
                    'recipient_count' => $email->recipient_count,
                    'sent_count' => $email->sent_count,
                    'failed_count' => $email->failed_count,
                    'finished' => $email->finished_at !== null,
                    'sender' => $email->sender?->name,
                    'sent_at' => $email->created_at?->toIso8601String(),
                ]),
            'maxBody' => self::MAX_BODY,
            'templates' => EmailTemplates::builtIn(),
            'savedTemplates' => EmailTemplates::saved(),
            'placeholders' => EmailTemplates::PLACEHOLDERS,
            'courses' => Course::query()
                ->whereHas('enrollments')
                ->orderBy('title')
                ->get(['id', 'title'])
                ->map(fn (Course $course) => ['id' => $course->id, 'title' => $course->title]),
        ]);
    }

    /**
     * Active users matching the picker's filters (name or email, role, course), for choosing recipients.
     */
    public function recipients(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_column(UserRole::cases(), 'value'))],
            'course_id' => ['nullable', 'integer'],
            'no_password' => ['nullable', 'boolean'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));

        $query = User::query()
            ->where('is_active', true)
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->when($request->boolean('no_password'), fn ($query) => $query->whereNull('admin_password'))
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($filters['course_id'] ?? null, fn ($query, int $courseId) => $query->whereHas('enrollments', fn ($enrollments) => $enrollments->where('course_id', $courseId)));

        $total = (clone $query)->count();

        $users = $query->orderBy('name')->limit(self::MAX_LISTED)->get(['id', 'name', 'email', 'role']);

        $withPassword = User::query()->whereKey($users->modelKeys())->whereNotNull('admin_password')->pluck('id')->flip();

        return response()->json([
            'total' => $total,
            'users' => $users->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role instanceof BackedEnum ? $user->role->value : $user->role,
                'has_password' => $withPassword->has($user->id),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'audience' => ['required', 'string', Rule::in([...AdminEmailSender::GROUPS, AdminEmailSender::SELECTED])],
            'user_ids' => [Rule::requiredIf($request->input('audience') === AdminEmailSender::SELECTED), 'array', 'max:'.self::MAX_LISTED],
            'user_ids.*' => ['integer', 'distinct'],
            'generate_missing' => ['sometimes', 'boolean'],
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
            'resets_passwords' => EmailTemplates::needsPassword($validated['subject'], $validated['body']),
            'recipient_count' => count($recipientIds),
        ]);

        $generateMissing = (bool) ($validated['generate_missing'] ?? false);

        ActivityLogger::record(ActivityAction::EmailSent, 'admin_email', (string) $email->id, $email->subject, [
            'recipients' => count($recipientIds),
            'with_password' => $email->resets_passwords,
            'generated_passwords' => $email->resets_passwords && $generateMissing,
        ]);

        defer(fn () => AdminEmailSender::deliver($email, $recipientIds, $generateMissing));

        return redirect()
            ->route('admin.emails.index')
            ->with('success', trans_choice('admin.emails.flash.queued', count($recipientIds), ['count' => count($recipientIds)]));
    }

    public function destroy(AdminEmail $adminEmail): RedirectResponse
    {
        $adminEmail->delete();

        ActivityLogger::record(ActivityAction::SentEmailDeleted, 'admin_email', (string) $adminEmail->id, $adminEmail->subject);

        return back()->with('success', __('admin.emails.flash.deleted'));
    }

    /**
     * Remove the whole sent-emails history.
     */
    public function clear(): RedirectResponse
    {
        $count = AdminEmail::query()->count();
        AdminEmail::query()->delete();

        ActivityLogger::record(ActivityAction::SentEmailsCleared, properties: ['count' => $count]);

        return back()->with('success', __('admin.emails.flash.cleared'));
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:'.self::MAX_BODY],
        ]);

        $template = EmailTemplate::query()->create([...$validated, 'created_by' => $request->user()->id]);

        ActivityLogger::record(ActivityAction::EmailTemplateSaved, 'email_template', (string) $template->id, $template->name);

        return back()->with('success', __('admin.emails.flash.template_saved'));
    }

    public function destroyTemplate(EmailTemplate $emailTemplate): RedirectResponse
    {
        $emailTemplate->delete();

        ActivityLogger::record(ActivityAction::EmailTemplateDeleted, 'email_template', (string) $emailTemplate->id, $emailTemplate->name);

        return back()->with('success', __('admin.emails.flash.template_deleted'));
    }

    /**
     * Who one sent email went to, and whether it reached each of them.
     */
    public function sentTo(AdminEmail $adminEmail): JsonResponse
    {
        return response()->json([
            'recipients' => $adminEmail->recipients()
                ->orderByRaw("case status when 'sent' then 1 else 0 end")
                ->orderBy('name')
                ->get(['id', 'user_id', 'name', 'email', 'status', 'error'])
                ->map(fn (AdminEmailRecipient $recipient) => [
                    'id' => $recipient->id,
                    'user_id' => $recipient->user_id,
                    'name' => $recipient->name,
                    'email' => $recipient->email,
                    'status' => $recipient->status,
                    'error' => $recipient->error,
                ]),
        ]);
    }
}
