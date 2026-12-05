<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EnrollStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $courseId = $this->route('course')?->id;

        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'batch_id' => [
                'nullable',
                'integer',
                Rule::exists('batch_course', 'batch_id')->where(fn ($query) => $query->where('course_id', $courseId)),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('user_id')) {
                    return;
                }

                $student = User::query()->find($this->integer('user_id'));

                if ($student === null || ! $student->hasRole(UserRole::Student)) {
                    $validator->errors()->add('user_id', __('admin.courses.enroll.must_be_student'));
                }

                if ($student !== null && ! $student->is_active) {
                    $validator->errors()->add('user_id', __('admin.courses.enroll.inactive_student'));
                }
            },
        ];
    }
}
