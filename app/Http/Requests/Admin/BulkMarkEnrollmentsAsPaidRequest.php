<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BulkMarkEnrollmentsAsPaidRequest extends FormRequest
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
            'amount' => ['nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'paid_at' => ['nullable', 'date'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->filled('amount') && (float) $this->input('amount') <= 0) {
                $validator->errors()->add('amount', __('admin.finances.mark_paid.invalid_amount'));
            }
        });
    }

    /**
     * @return list<int>
     */
    public function enrollmentIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->validated('enrollment_ids'))));
    }

    public function amountPaidCents(): ?int
    {
        if (! $this->filled('amount')) {
            return null;
        }

        return (int) round(((float) $this->input('amount')) * 100);
    }
}
