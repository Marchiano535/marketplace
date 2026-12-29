<?php

namespace App\Domain\Shipping;

use App\Models\User;
use LogicException;

/** Skeleton — implementasi penuh di M2. */
class ShippingService
{
    /**
     * @param  array<int, mixed>  $items
     * @return array<string, mixed>
     */
    public function quote(User $buyer, array $items): array
    {
        throw new LogicException('ShippingService::quote belum diimplementasikan (M2).');
    }
}
