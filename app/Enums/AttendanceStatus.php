<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';

    public function label(): string
    {
        return match ($this) {
            self::Present => __('attendance.status.present'),
            self::Absent => __('attendance.status.absent'),
            self::Late => __('attendance.status.late'),
        };
    }

    public function countsAsAttended(): bool
    {
        return $this === self::Present || $this === self::Late;
    }
}
