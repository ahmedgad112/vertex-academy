<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCertificateDesignRequest extends FormRequest
{
    /**
     * A design is one A4 page, so 10 MB is plenty even for a print-quality PDF.
     */
    public const MAX_KILOBYTES = 10240;

    public function authorize(): bool
    {
        return $this->user()?->hasPermission(Permission::ManageCertificates) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:120'],
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::MAX_KILOBYTES],
        ];
    }
}
