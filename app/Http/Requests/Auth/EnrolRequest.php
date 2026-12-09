<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Countries;
use App\Support\EnrolmentDocuments;
use App\Support\EnrolmentEmailCodes;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * The public enrol form: a learner account, or a request to join as an instructor.
 * Both ask for the same data; every field is required.
 */
class EnrolRequest extends FormRequest
{
    /** Largest profile photo accepted, in kilobytes. Photos are shrunk in the browser and again on the server. */
    public const MAX_PHOTO_KILOBYTES = 20480;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('id_passport'))) {
            $this->merge(['id_passport' => Str::upper(trim($this->input('id_passport')))]);
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $profileTable = $this->isInstructor() ? 'instructor_profiles' : 'student_profiles';

        return [
            'role' => ['required', Rule::in([UserRole::Learner->value, UserRole::Instructor->value])],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255', Rule::unique(User::class),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && ! EnrolmentEmailCodes::isVerified($this->session(), $value)) {
                        $fail(__('auth.enrol.code.required'));
                    }
                },
            ],
            'password' => ['required', 'confirmed', Password::defaults()],
            'id_passport' => ['required', 'string', 'max:100', Rule::unique($profileTable, 'id_passport')],
            'id_document' => EnrolmentDocuments::rules(),
            'nationality' => ['required', 'string', Rule::in(Countries::names())],
            'country' => ['required', 'string', Rule::in(Countries::names())],
            'phone' => ['required', 'string', 'min:6', 'max:40'],
            'job_title_id' => ['required', 'integer', Rule::exists('job_titles', 'id')->where('is_active', true)],
            'workplace' => ['required', 'string', 'max:255'],
            'certificate' => EnrolmentDocuments::rules(),
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:'.self::MAX_PHOTO_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_passport' => __('auth.register.id_passport'),
            'id_document' => __('auth.enrol.id_document'),
            'nationality' => __('auth.enrol.nationality'),
            'job_title_id' => __('auth.enrol.job_title'),
            'workplace' => __('auth.enrol.workplace'),
            'certificate' => __('auth.enrol.certificate'),
            'photo' => __('auth.enrol.photo'),
        ];
    }

    public function isInstructor(): bool
    {
        return $this->input('role') === UserRole::Instructor->value;
    }
}
