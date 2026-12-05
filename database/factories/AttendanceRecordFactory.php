<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'batch_id' => Batch::factory(),
            'session_date' => fake()->date(),
            'status' => AttendanceStatus::Present,
            'marked_by' => User::factory()->instructor(),
        ];
    }

    public function absent(): static
    {
        return $this->state(fn () => ['status' => AttendanceStatus::Absent]);
    }

    public function late(): static
    {
        return $this->state(fn () => ['status' => AttendanceStatus::Late]);
    }
}
