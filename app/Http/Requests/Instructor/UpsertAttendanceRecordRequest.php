<?php

namespace App\Http\Requests\Instructor;

use App\Enums\AttendanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertAttendanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'session_date' => ['required', 'date'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
        ];
    }
}
