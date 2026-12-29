<?php

namespace App\Contracts;

interface PaymentGatewayInterface
{
    /**
     * Buat tagihan pembayaran (VA/QRIS/e-wallet) di payment gateway.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function charge(string $invoiceNumber, int $amount, string $method, array $options = []): array;

    /**
     * Validasi signature notifikasi webhook.
     */
    public function verifyWebhook(string $payload, string $signature): bool;

    /**
     * Kembalikan dana (penuh/sebagian) ke pembeli.
     *
     * @return array<string, mixed>
     */
    public function refund(string $externalId, int $amount, string $reason = ''): array;
}
