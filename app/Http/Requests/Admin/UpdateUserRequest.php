<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->route('user');

        return $this->user()?->can('update', $user) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('id_passport'))) {
            $this->merge(['id_passport' => Str::upper(trim($this->input('id_passport')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::exists('roles', 'key')],
            'is_active' => ['required', 'boolean'],
            'id_passport' => [
                'nullable',
                'required_if:role,student',
                'string',
                'max:100',
                Rule::unique('student_profiles', 'id_passport')->ignore($user->id, 'user_id'),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'affiliation' => ['nullable', 'required_if:role,student', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:120'],
            'certificates_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
