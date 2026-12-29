<?php

namespace App\Enums;

enum WalletTransactionType: string
{
    case EscrowRelease = 'escrow_release';
    case Commission = 'commission';
    case WithdrawalHold = 'withdrawal_hold';
    case WithdrawalPaid = 'withdrawal_paid';
    case WithdrawalReject = 'withdrawal_reject';
    case RefundAdjustment = 'refund_adjustment';

    public function label(): string
    {
        return match ($this) {
            self::EscrowRelease => 'Rilis Escrow',
            self::Commission => 'Komisi',
            self::WithdrawalHold => 'Hold Withdraw',
            self::WithdrawalPaid => 'Payout Dibayar',
            self::WithdrawalReject => 'Payout Ditolak',
            self::RefundAdjustment => 'Penyesuaian Refund',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::EscrowRelease => 'green',
            self::Commission => 'indigo',
            self::WithdrawalHold => 'amber',
            self::WithdrawalPaid => 'blue',
            self::WithdrawalReject => 'orange',
            self::RefundAdjustment => 'rose',
        };
    }
}
