<?php

namespace App\Enums;

enum VoucherDiscountType: string
{
    case Fixed = 'fixed';
    case Percent = 'percent';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Nominal',
            self::Percent => 'Persen',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Fixed => 'emerald',
            self::Percent => 'indigo',
        };
    }
}
