<?php

namespace App\Domain\Disputes;

use App\Models\Admin;
use App\Models\Order;
use App\Models\User;
use LogicException;

/** Skeleton — implementasi penuh di M4. */
class DisputeService
{
    /** Buka komplain dan bekukan escrow. */
    public function open(Order $order, User $buyer, string $reason): void
    {
        throw new LogicException('DisputeService::open belum diimplementasikan (M4).');
    }

    /**
     * Putusan CS atas sengketa.
     *
     * @param  array<string, mixed>  $decision
     */
    public function resolve(Order $order, Admin $admin, array $decision): void
    {
        throw new LogicException('DisputeService::resolve belum diimplementasikan (M4).');
    }
}
