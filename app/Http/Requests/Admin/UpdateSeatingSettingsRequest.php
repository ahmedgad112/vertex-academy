<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSeatingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageSiteContent) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'default_format' => ['required', 'string', 'max:120', 'regex:/\{seq(?::\d+)?\}/'],
            'batches' => ['nullable', 'array'],
            'batches.*.id' => ['required', 'integer', Rule::exists('batches', 'id')],
            'batches.*.seating_format' => ['required', 'string', 'max:120', 'regex:/\{seq(?::\d+)?\}/'],
            'batches.*.seating_next' => ['required', 'integer', 'min:1', 'max:999999'],
        ];
    }
}
