<?php

namespace App\Enums;

enum DisputeStatus: string
{
    case Open = 'open';
    case AwaitingSeller = 'awaiting_seller';
    case UnderReview = 'under_review';
    case EscalatedToAdmin = 'escalated_to_admin';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Dibuka',
            self::AwaitingSeller => 'Menunggu Seller',
            self::UnderReview => 'Ditinjau',
            self::EscalatedToAdmin => 'Eskalasi Admin',
            self::Resolved => 'Selesai',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'amber',
            self::AwaitingSeller => 'sky',
            self::UnderReview => 'blue',
            self::EscalatedToAdmin => 'orange',
            self::Resolved => 'green',
        };
    }
}
