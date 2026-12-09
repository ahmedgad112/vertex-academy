<?php

namespace App\Enums;

enum InstructorRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __("admin.instructor_requests.status.{$this->value}");
    }
}
