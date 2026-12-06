<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class RevokeEnrollmentPaymentRequest extends FormRequest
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
        ];
    }

    public function note(): string
    {
        return trim((string) $this->validated('note'));
    }
}
