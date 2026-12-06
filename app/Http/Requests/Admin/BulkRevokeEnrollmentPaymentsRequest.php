<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class BulkRevokeEnrollmentPaymentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $user->hasPermission(Permission::ManageEnrollments)
            || $user->hasPermission(Permission::ViewReports);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enrollment_ids' => ['required', 'array', 'min:1'],
            'enrollment_ids.*' => ['integer', 'distinct', 'exists:enrollments,id'],
            'note' => ['required', 'string', 'min:2', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => __('admin.finances.revoke_paid.note_required'),
            'note.min' => __('admin.finances.revoke_paid.note_required'),
            'enrollment_ids.required' => __('admin.finances.bulk.none_selected'),
        ];
    }

    /**
     * @return list<int>
     */
    public function enrollmentIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->validated('enrollment_ids'))));
    }

    public function note(): string
    {
        return trim((string) $this->validated('note'));
    }
}
