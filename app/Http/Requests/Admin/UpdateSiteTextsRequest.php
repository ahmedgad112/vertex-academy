<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteTextsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::ManageSiteContent->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'texts' => ['required', 'array'],
            'texts.*.en' => ['nullable', 'string', 'max:10000'],
            'texts.*.ar' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
