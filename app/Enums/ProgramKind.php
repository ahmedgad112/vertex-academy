<?php

namespace App\Enums;

enum ProgramKind: string
{
    case Certification = 'certification';
    case Training = 'training';
    case ShortCourse = 'short_course';

    public function label(): string
    {
        return match ($this) {
            self::Certification => 'Professional certification program',
            self::Training => 'Training & capacity building program',
            self::ShortCourse => 'Short course',
        };
    }
}
