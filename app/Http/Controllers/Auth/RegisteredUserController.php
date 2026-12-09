<?php

namespace App\Http\Controllers\Auth;

use App\Enums\InstructorRequestStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EnrolRequest;
use App\Models\JobTitle;
use App\Models\User;
use App\Support\AcademicId;
use App\Support\Countries;
use App\Support\EnrolmentDocuments;
use App\Support\EnrolmentEmailCodes;
use App\Support\ProfilePhotoProcessor;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class RegisteredUserController extends Controller
{
    /**
     * The enrol page: learner account or instructor request.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/Register', [
            'countries' => Countries::options(),
            'jobTitles' => JobTitle::options(),
            'initialRole' => $request->query('as') === 'instructor' ? UserRole::Instructor->value : UserRole::Learner->value,
            'maxUploadKb' => EnrolmentDocuments::MAX_KILOBYTES,
            'maxPhotoKb' => EnrolRequest::MAX_PHOTO_KILOBYTES,
            'prefillEmail' => EnrolmentEmailCodes::verifiedEmail($request->session()) ?? $request->session()->get('enrol_email'),
            'verifiedEmail' => EnrolmentEmailCodes::verifiedEmail($request->session()),
            'codeLength' => 6,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Learners get an active account and are signed in. Instructors wait for an admin to accept them.
     */
    public function store(EnrolRequest $request, ProfilePhotoProcessor $photos): RedirectResponse
    {
        $validated = $request->validated();
        $isInstructor = $request->isInstructor();

        $idDocument = EnrolmentDocuments::store($request->file('id_document'), 'id');
        $certificate = EnrolmentDocuments::store($request->file('certificate'), 'certificate');

        $photoPath = null;

        try {
            $user = DB::transaction(function () use ($request, $photos, &$photoPath, $validated, $isInstructor, $idDocument, $certificate): User {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => $isInstructor ? UserRole::Instructor : UserRole::Learner,
                    'is_active' => ! $isInstructor,
                ]);
                $photoPath = $photos->store($request->file('photo'), $user->id);
                $user->forceFill(['email_verified_at' => now(), 'photo_path' => $photoPath])->save();

                $shared = [
                    'id_passport' => $validated['id_passport'],
                    'phone' => $validated['phone'],
                    'country' => $validated['country'],
                    'nationality' => $validated['nationality'],
                    'job_title_id' => $validated['job_title_id'],
                    'id_document_path' => $idDocument,
                    'certificate_path' => $certificate,
                ];

                if ($isInstructor) {
                    $user->instructorProfile()->create([
                        ...$shared,
                        'workplace' => $validated['workplace'],
                        'status' => InstructorRequestStatus::Pending,
                    ]);
                } else {
                    $user->studentProfile()->create([
                        ...$shared,
                        'academic_id' => AcademicId::next(),
                        'affiliation' => $validated['workplace'],
                        'photo_path' => $photoPath,
                    ]);
                }

                return $user;
            });
        } catch (Throwable $exception) {
            EnrolmentDocuments::delete($idDocument);
            EnrolmentDocuments::delete($certificate);
            $photos->delete($photoPath);

            throw $exception;
        }

        EnrolmentEmailCodes::forget($request->session());
        $request->session()->forget('enrol_email');

        if ($isInstructor) {
            return redirect()
                ->route('instructor.login')
                ->with('status', __('auth.enrol.instructor_submitted'));
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('student.dashboard');
    }
}
