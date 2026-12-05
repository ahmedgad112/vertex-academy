<?php

namespace App\Http\Requests\Instructor;

use App\Models\CourseWeek;
use App\Models\Lecture;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LectureRequest extends FormRequest
{
    /**
     * The request targets either a week (create) or a lecture (update).
     */
    public function authorize(): bool
    {
        $week = $this->route('week');

        if (! $week instanceof CourseWeek) {
            $lecture = $this->route('lecture');
            $week = $lecture instanceof Lecture ? $lecture->week : null;
        }

        return $week !== null && ($this->user()?->can('manage', $week) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_free_preview' => ['boolean'],
        ];
    }
}
