<?php

namespace App\Domain\Payments\Adapters;

use App\Contracts\PaymentGatewayInterface;
use LogicException;

/** Skeleton — implementasi penuh di M2. */
class MockPaymentGateway implements PaymentGatewayInterface
{
    public function charge(string $invoiceNumber, int $amount, string $method, array $options = []): array
    {
        throw new LogicException('MockPaymentGateway::charge belum diimplementasikan (M2).');
    }

    public function verifyWebhook(string $payload, string $signature): bool
    {
        throw new LogicException('MockPaymentGateway::verifyWebhook belum diimplementasikan (M2).');
    }

    public function refund(string $externalId, int $amount, string $reason = ''): array
    {
        throw new LogicException('MockPaymentGateway::refund belum diimplementasikan (M2).');
    }
}
