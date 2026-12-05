<?php

namespace App\Http\Requests\Student;

use App\Models\User;
use App\Support\Countries;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentProfileRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['required', 'string', 'max:40'],
            'affiliation' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:120', Rule::in(Countries::names())],
            'certificates_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
