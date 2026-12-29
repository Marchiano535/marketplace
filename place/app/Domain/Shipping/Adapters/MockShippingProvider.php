<?php

namespace App\Domain\Shipping\Adapters;

use App\Contracts\ShippingProviderInterface;
use LogicException;

/** Skeleton — implementasi penuh di M2. */
class MockShippingProvider implements ShippingProviderInterface
{
    public function quoteRates(int $originAreaId, int $destinationAreaId, int $weightGram, array $couriers = []): array
    {
        throw new LogicException('MockShippingProvider::quoteRates belum diimplementasikan (M2).');
    }

    public function createShipment(string $orderNumber, array $payload): array
    {
        throw new LogicException('MockShippingProvider::createShipment belum diimplementasikan (M2).');
    }

    public function track(string $trackingNumber): array
    {
        throw new LogicException('MockShippingProvider::track belum diimplementasikan (M2).');
    }
}
