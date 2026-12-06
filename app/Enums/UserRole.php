<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Instructor = 'instructor';
    case Learner = 'learner';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('roles.admin'),
            self::Instructor => __('roles.instructor'),
            self::Learner => __('roles.learner'),
        };
    }

    public function portalRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Instructor => 'instructor.dashboard',
            self::Learner => 'student.dashboard',
        };
    }
}
