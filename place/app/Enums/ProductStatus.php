<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Active = 'active';
    case Inactive = 'inactive';
    case Banned = 'banned';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Menunggu Review',
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
            self::Banned => 'Diblokir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'zinc',
            self::Pending => 'amber',
            self::Active => 'green',
            self::Inactive => 'zinc',
            self::Banned => 'red',
        };
    }
}
