<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MarkEnrollmentAsPaidRequest extends FormRequest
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

    public function amountPaidCents(): ?int
    {
        if (! $this->filled('amount')) {
            return null;
        }

        return (int) round(((float) $this->input('amount')) * 100);
    }
}
