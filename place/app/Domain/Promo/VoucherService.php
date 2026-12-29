<?php

namespace App\Domain\Promo;

use App\Models\User;
use LogicException;

/** Skeleton — implementasi penuh di M2. */
class VoucherService
{
    /**
     * @param  array<int, mixed>  $items
     * @return array<string, mixed>
     */
    public function validate(string $code, User $buyer, array $items): array
    {
        throw new LogicException('VoucherService::validate belum diimplementasikan (M2).');
    }
}
