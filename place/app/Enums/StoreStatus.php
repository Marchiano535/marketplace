<?php

namespace App\Enums;

enum StoreStatus: string
{
    case PendingReview = 'pending_review';
    case Active = 'active';
    case Rejected = 'rejected';
    case Holiday = 'holiday';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Menunggu Review',
            self::Active => 'Aktif',
            self::Rejected => 'Ditolak',
            self::Holiday => 'Libur',
            self::Suspended => 'Ditangguhkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingReview => 'amber',
            self::Active => 'green',
            self::Rejected => 'red',
            self::Holiday => 'sky',
            self::Suspended => 'zinc',
        };
    }
}
