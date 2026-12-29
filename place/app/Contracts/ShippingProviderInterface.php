<?php

namespace App\Contracts;

interface ShippingProviderInterface
{
    /**
     * Hitung tarif ongkir per kurir tujuan.
     *
     * @param  array<int, string>  $couriers
     * @return array<int, array<string, mixed>>
     */
    public function quoteRates(int $originAreaId, int $destinationAreaId, int $weightGram, array $couriers = []): array;

    /**
     * Buat pengiriman dan kembalikan nomor resi.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createShipment(string $orderNumber, array $payload): array;

    /**
     * Ambil riwayat pelacakan paket.
     *
     * @return array<int, array<string, mixed>>
     */
    public function track(string $trackingNumber): array;
}
