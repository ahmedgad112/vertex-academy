<?php

namespace App\Http\Requests\Instructor;

use App\Models\Course;
use App\Models\CourseWeek;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CourseWeekRequest extends FormRequest
{
    /**
     * The request targets either a course (create) or a week (update).
     */
    public function authorize(): bool
    {
        $course = $this->route('course');

        if ($course instanceof Course) {
            return $this->user()?->can('manageContent', $course) ?? false;
        }

        $week = $this->route('week');

        return $week instanceof CourseWeek && ($this->user()?->can('manage', $week) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
