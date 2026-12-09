<?php

namespace App\Http\Controllers;

use App\Enums\ActivityAction;
use App\Models\ContactMessage;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Saves a message sent from the public Contact page into the admin inbox.
 */
class ContactMessageSubmitController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Bots fill every field, people never see this one.
        if (filled($request->input('website'))) {
            return back()->with('success', __('site.contact.sent'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'message' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        $message = ContactMessage::query()->create([
            'user_id' => $request->user()?->id,
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'message' => trim($validated['message']),
            'ip_address' => $request->ip(),
        ]);

        ActivityLogger::record(ActivityAction::ContactMessageReceived, 'contact_message', (string) $message->id, $message->name.' · '.$message->email);

        return back()->with('success', __('site.contact.sent'));
    }
}
