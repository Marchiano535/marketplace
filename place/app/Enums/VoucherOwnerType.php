<?php

namespace App\Enums;

enum VoucherOwnerType: string
{
    case Platform = 'platform';
    case Store = 'store';

    public function label(): string
    {
        return match ($this) {
            self::Platform => 'Platform',
            self::Store => 'Toko',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Platform => 'blue',
            self::Store => 'purple',
        };
    }
}
