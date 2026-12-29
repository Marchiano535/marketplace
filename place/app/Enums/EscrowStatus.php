<?php

namespace App\Enums;

enum EscrowStatus: string
{
    case None = 'none';
    case Held = 'held';
    case Released = 'released';
    case Frozen = 'frozen';
    case RefundedFull = 'refunded_full';
    case RefundedPartial = 'refunded_partial';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Tidak Ada',
            self::Held => 'Ditahan',
            self::Released => 'Dirilis',
            self::Frozen => 'Dibekukan',
            self::RefundedFull => 'Refund Penuh',
            self::RefundedPartial => 'Refund Sebagian',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::None => 'zinc',
            self::Held => 'amber',
            self::Released => 'green',
            self::Frozen => 'orange',
            self::RefundedFull => 'rose',
            self::RefundedPartial => 'pink',
        };
    }
}
