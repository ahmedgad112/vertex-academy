<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Notifications\AdminMessage;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * The inbox of messages people sent from the Contact page, with replies by email.
 */
class ContactMessageController extends Controller
{
    private const PER_PAGE = 30;

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['unread', 'unreplied', 'replied'])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));

        $messages = ContactMessage::query()
            ->with('replier:id,name')
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('message', 'like', '%'.$search.'%')))
            ->when(($filters['status'] ?? null) === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when(($filters['status'] ?? null) === 'unreplied', fn ($query) => $query->whereNull('replied_at'))
            ->when(($filters['status'] ?? null) === 'replied', fn ($query) => $query->whereNotNull('replied_at'))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (ContactMessage $message) => [
                'id' => $message->id,
                'name' => $message->name,
                'email' => $message->email,
                'message' => $message->message,
                'is_member' => $message->user_id !== null,
                'read' => $message->read_at !== null,
                'reply_body' => $message->reply_body,
                'replied_at' => $message->replied_at?->toIso8601String(),
                'replied_by' => $message->replier?->name,
                'created_at' => $message->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Messages/Index', [
            'messages' => $messages,
            'filters' => ['search' => $search, 'status' => $filters['status'] ?? ''],
            'unread' => ContactMessage::query()->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(ContactMessage $contactMessage): RedirectResponse
    {
        if ($contactMessage->read_at === null) {
            $contactMessage->forceFill(['read_at' => now()])->save();
        }

        return back();
    }

    public function reply(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        try {
            Notification::route('mail', [$contactMessage->email => $contactMessage->name])
                ->notify((new AdminMessage($validated['subject'], $validated['body']))->greetingName($contactMessage->name));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['body' => __('admin.messages.reply_failed')]);
        }

        $contactMessage->forceFill([
            'reply_body' => $validated['body'],
            'replied_by' => $request->user()->id,
            'replied_at' => now(),
            'read_at' => $contactMessage->read_at ?? now(),
        ])->save();

        ActivityLogger::record(ActivityAction::ContactMessageReplied, 'contact_message', (string) $contactMessage->id, $contactMessage->name.' · '.Str::limit($validated['subject'], 60));

        return back()->with('success', __('admin.messages.flash.replied'));
    }

    public function destroy(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->delete();

        ActivityLogger::record(ActivityAction::ContactMessageDeleted, 'contact_message', (string) $contactMessage->id, $contactMessage->name);

        return back()->with('success', __('admin.messages.flash.deleted'));
    }
}
