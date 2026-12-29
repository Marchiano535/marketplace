<?php

namespace App\Domain\Wallet;

use App\Models\Order;
use LogicException;

/** Skeleton — implementasi penuh di M3. */
class EscrowLedgerService
{
    /** Rilis dana escrow saat order completed (komisi + saldo seller). */
    public function release(Order $order): void
    {
        throw new LogicException('EscrowLedgerService::release belum diimplementasikan (M3).');
    }
}
