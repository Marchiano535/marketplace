<?php

namespace Tests\Unit;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\ShippingProviderInterface;
use App\Domain\Payments\Adapters\MockPaymentGateway;
use App\Domain\Shipping\Adapters\MockShippingProvider;
use App\Enums\AdminRole;
use App\Enums\CheckoutPaymentStatus;
use App\Enums\DisputeStatus;
use App\Enums\EscrowStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Enums\VoucherDiscountType;
use App\Enums\VoucherOwnerType;
use App\Enums\VoucherTarget;
use App\Enums\WalletDirection;
use App\Enums\WalletTransactionType;
use App\Enums\WithdrawalStatus;
use Tests\TestCase;

class DomainFoundationTest extends TestCase
{
    public function test_enums_are_backed_with_expected_values(): void
    {
        $expected = [
            CheckoutPaymentStatus::class => ['pending', 'paid', 'expired', 'failed', 'cancelled'],
            OrderStatus::class => ['awaiting_payment', 'paid', 'processing', 'shipped', 'delivered', 'completed', 'disputed', 'returned', 'refunded', 'cancelled', 'expired'],
            EscrowStatus::class => ['none', 'held', 'released', 'frozen', 'refunded_full', 'refunded_partial'],
            StoreStatus::class => ['pending_review', 'active', 'rejected', 'holiday', 'suspended'],
            ProductStatus::class => ['draft', 'pending', 'active', 'inactive', 'banned'],
            WithdrawalStatus::class => ['pending', 'processing', 'completed', 'rejected'],
            DisputeStatus::class => ['open', 'awaiting_seller', 'under_review', 'escalated_to_admin', 'resolved'],
            AdminRole::class => ['super_admin', 'moderator', 'finance', 'cs'],
            ProductCondition::class => ['new', 'used'],
            WalletDirection::class => ['credit', 'debit'],
            WalletTransactionType::class => ['escrow_release', 'commission', 'withdrawal_hold', 'withdrawal_paid', 'withdrawal_reject', 'refund_adjustment'],
            VoucherOwnerType::class => ['platform', 'store'],
            VoucherTarget::class => ['product', 'shipping'],
            VoucherDiscountType::class => ['fixed', 'percent'],
        ];

        foreach ($expected as $enum => $values) {
            $this->assertSame($values, array_column($enum::cases(), 'value'), $enum);

            foreach ($enum::cases() as $case) {
                $this->assertNotSame('', $case->label(), $enum);
                $this->assertNotSame('', $case->color(), $enum);
            }
        }
    }

    public function test_mock_adapters_implement_their_contracts(): void
    {
        $this->assertInstanceOf(PaymentGatewayInterface::class, new MockPaymentGateway);
        $this->assertInstanceOf(ShippingProviderInterface::class, new MockShippingProvider);
    }

    public function test_container_binds_gateway_contracts_to_mock_adapters(): void
    {
        $this->assertInstanceOf(MockPaymentGateway::class, app(PaymentGatewayInterface::class));
        $this->assertInstanceOf(MockShippingProvider::class, app(ShippingProviderInterface::class));
    }
}
