<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProfilePhotoRequest;
use App\Support\ProfilePhotoProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfilePhotoController extends Controller
{
    public function store(StoreProfilePhotoRequest $request, ProfilePhotoProcessor $processor): RedirectResponse
    {
        $user = $request->user();

        $path = $processor->store(
            $request->file('photo'),
            $user->id,
            $user->photo_path,
        );

        $user->forceFill(['photo_path' => $path])->save();

        if ($user->studentProfile) {
            $user->studentProfile->update(['photo_path' => $path]);
        }

        return redirect()
            ->to($this->profileEditUrl($request))
            ->with('success', __('portal.profile.photo_saved'));
    }

    public function destroy(Request $request, ProfilePhotoProcessor $processor): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        if ($user->photo_path) {
            $processor->delete($user->photo_path);
            $user->forceFill(['photo_path' => null])->save();
        }

        if ($user->studentProfile?->photo_path) {
            $user->studentProfile->update(['photo_path' => null]);
        }

        return redirect()
            ->to($this->profileEditUrl($request))
            ->with('success', __('portal.profile.photo_removed'));
    }

    protected function profileEditUrl(Request $request): string
    {
        $user = $request->user();

        if ($user?->isStudent()) {
            return route('student.profile.edit');
        }

        if ($user?->isInstructor()) {
            return route('instructor.profile.edit');
        }

        return route('profile.edit');
    }
}
