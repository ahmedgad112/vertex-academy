<?php

namespace App\Enums;

enum CourseStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Ended = 'ended';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('course.status.draft'),
            self::Published => __('course.status.published'),
            self::Ended => __('course.status.ended'),
            self::Archived => __('course.status.archived'),
        };
    }
}
