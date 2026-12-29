<?php

namespace App\Enums;

enum VoucherTarget: string
{
    case Product = 'product';
    case Shipping = 'shipping';

    public function label(): string
    {
        return match ($this) {
            self::Product => 'Produk',
            self::Shipping => 'Ongkir',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Product => 'sky',
            self::Shipping => 'cyan',
        };
    }
}
