<?php

namespace App\Domain\Payments;

use LogicException;

/** Skeleton — implementasi penuh di M2. */
class PaymentService
{
    /** Proses webhook pembayaran secara idempoten. */
    public function handleWebhook(string $gateway, string $payload, string $signature): void
    {
        throw new LogicException('PaymentService::handleWebhook belum diimplementasikan (M2).');
    }
}
