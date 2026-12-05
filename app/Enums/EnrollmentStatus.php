<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case PendingPayment = 'pending_payment';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => __('enrollment.status.pending_payment'),
            self::Active => __('enrollment.status.active'),
            self::Completed => __('enrollment.status.completed'),
            self::Cancelled => __('enrollment.status.cancelled'),
        };
    }

    public function unlocksAccess(): bool
    {
        return $this === self::Active || $this === self::Completed;
    }
}
