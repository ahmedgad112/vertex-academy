<?php

namespace App\Http\Requests\Admin;

use App\Models\Certificate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UnpublishCertificatesRequest extends FormRequest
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
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $course = $this->route('course');
                $userIds = collect($this->input('user_ids', []))->map(fn ($id) => (int) $id)->all();

                $unpublishable = Certificate::query()
                    ->where('course_id', $course->id)
                    ->whereIn('user_id', $userIds)
                    ->whereNotNull('published_at')
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $missing = array_values(array_diff($userIds, $unpublishable));

                if ($missing !== []) {
                    $validator->errors()->add(
                        'user_ids',
                        __('admin.certificates.unpublish.invalid_selection'),
                    );
                }
            },
        ];
    }
}
