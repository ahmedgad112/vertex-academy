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

                $existing = Certificate::query()
                    ->where('course_id', $course->id)
                    ->whereIn('user_id', $userIds)
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $missing = array_values(array_diff($userIds, $existing));

                if ($missing !== []) {
                    $validator->errors()->add(
                        'user_ids',
                        __('admin.certificates.unpublish.invalid_selection'),
                    );

                    return;
                }

                $hasPublished = Certificate::query()
                    ->where('course_id', $course->id)
                    ->whereIn('user_id', $userIds)
                    ->whereNotNull('published_at')
                    ->exists();

                if (! $hasPublished) {
                    $validator->errors()->add(
                        'user_ids',
                        __('admin.certificates.unpublish.none_published'),
                    );
                }
            },
        ];
    }
}
