<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreLearnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('id_passport'))) {
            $this->merge(['id_passport' => Str::upper(trim($this->input('id_passport')))]);
        }

        if (is_string($this->input('academic_id'))) {
            $this->merge(['academic_id' => Str::upper(trim($this->input('academic_id')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'is_active' => ['sometimes', 'boolean'],
            'academic_id' => [
                'nullable',
                'string',
                'max:32',
                'regex:/^VA-\d{4}-\d{6}$/',
                Rule::unique('student_profiles', 'academic_id'),
            ],
            'id_passport' => [
                'required',
                'string',
                'max:100',
                Rule::unique('student_profiles', 'id_passport'),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'affiliation' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:120'],
            'governorate' => ['nullable', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'certificates_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
