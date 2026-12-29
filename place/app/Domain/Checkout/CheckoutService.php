<?php

namespace App\Domain\Checkout;

use App\Models\User;
use LogicException;

/** Skeleton — implementasi penuh di M2. */
class CheckoutService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function checkout(User $buyer, array $payload): array
    {
        throw new LogicException('CheckoutService::checkout belum diimplementasikan (M2).');
    }
}
