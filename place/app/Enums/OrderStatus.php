<?php

namespace App\Enums;

enum OrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Disputed = 'disputed';
    case Returned = 'returned';
    case Refunded = 'refunded';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu Pembayaran',
            self::Paid => 'Dibayar',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
            self::Delivered => 'Terkirim',
            self::Completed => 'Selesai',
            self::Disputed => 'Sengketa',
            self::Returned => 'Dikembalikan',
            self::Refunded => 'Dikembalikan Dana',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'amber',
            self::Paid => 'blue',
            self::Processing => 'indigo',
            self::Shipped => 'sky',
            self::Delivered => 'cyan',
            self::Completed => 'green',
            self::Disputed => 'orange',
            self::Returned => 'violet',
            self::Refunded => 'rose',
            self::Cancelled => 'zinc',
            self::Expired => 'zinc',
        };
    }
}
