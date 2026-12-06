<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AddStudentToBatchRequest extends FormRequest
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
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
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
                $batch = $this->route('batch');

                if ($student === null || ! $student->hasRole(UserRole::Learner)) {
                    $validator->errors()->add('user_id', __('admin.courses.enroll.must_be_learner'));

                    return;
                }

                if (! $student->is_active) {
                    $validator->errors()->add('user_id', __('admin.courses.enroll.inactive_learner'));

                    return;
                }

                if ($batch !== null && (int) $student->studentProfile?->batch_id === (int) $batch->id) {
                    $validator->errors()->add('user_id', __('admin.batches.add_learner.already_in_batch'));
                }
            },
        ];
    }
}
