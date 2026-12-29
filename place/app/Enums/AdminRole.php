<?php

namespace App\Enums;

enum AdminRole: string
{
    case SuperAdmin = 'super_admin';
    case Moderator = 'moderator';
    case Finance = 'finance';
    case Cs = 'cs';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Moderator => 'Moderator',
            self::Finance => 'Finance',
            self::Cs => 'Customer Service',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SuperAdmin => 'purple',
            self::Moderator => 'blue',
            self::Finance => 'emerald',
            self::Cs => 'amber',
        };
    }
}
