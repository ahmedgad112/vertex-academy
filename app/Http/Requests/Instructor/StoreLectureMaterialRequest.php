<?php

namespace App\Http\Requests\Instructor;

use App\Enums\MaterialType;
use App\Models\Lecture;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreLectureMaterialRequest extends FormRequest
{
    /**
     * Largest accepted upload, in kilobytes (500 MB).
     */
    public const MAX_KILOBYTES = 512000;

    public function authorize(): bool
    {
        $lecture = $this->route('lecture');

        return $lecture instanceof Lecture
            && ($this->user()?->can('manage', $lecture->week) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'file' => [
                'required',
                'file',
                'extensions:'.implode(',', MaterialType::allowedExtensions()),
                'mimetypes:application/pdf,video/mp4,video/webm,video/quicktime',
                'max:'.self::MAX_KILOBYTES,
            ],
        ];
    }
}
