<?php

namespace Tests\Feature;

use App\Enums\WalletDirection;
use App\Enums\WalletTransactionType;
use App\Models\Address;
use App\Models\Admin;
use App\Models\BankAccount;
use App\Models\Banner;
use App\Models\Category;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreVerification;
use App\Models\StoreWallet;
use App\Models\User;
use App\Models\Voucher;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class MarketplaceFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_all_39_tables(): void
    {
        $tables = [
            'users', 'admins', 'addresses', 'stores', 'store_verifications', 'store_couriers', 'store_followers',
            'categories', 'products', 'product_images', 'product_variants', 'wishlists', 'product_discussions',
            'cart_items', 'checkouts', 'orders', 'order_items', 'order_status_logs',
            'payments', 'payment_webhook_logs', 'store_wallets', 'wallet_transactions', 'bank_accounts', 'withdrawals', 'refunds',
            'shipments', 'shipment_trackings',
            'reviews', 'review_images', 'disputes', 'dispute_messages', 'vouchers', 'voucher_usages',
            'conversations', 'messages', 'notifications', 'banners', 'platform_settings', 'audit_logs',
        ];

        $this->assertCount(39, $tables);
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} tidak ditemukan.");
        }

        foreach (['sessions', 'cache', 'jobs', 'password_reset_tokens'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }

    public function test_seeders_are_idempotent_and_populate_demo_data(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(4, Admin::count());
        $this->assertSame(12, Category::count());
        $this->assertSame(2, Store::where('status', 'active')->count());
        $this->assertSame(3, User::count());
        $this->assertSame(6, Product::where('status', 'active')->count());
        $this->assertSame(9, ProductVariant::count());
        $this->assertSame(2, StoreWallet::count());
        $this->assertSame(2, Voucher::count());
        $this->assertSame(2, Banner::count());
        $this->assertSame(5, PlatformSetting::count());
        $this->assertSame(1, Address::where('is_default', true)->count());
    }

    public function test_sensitive_columns_are_encrypted_at_rest(): void
    {
        $this->seed();
        $store = Store::firstOrFail();

        $verification = StoreVerification::create([
            'store_id' => $store->id,
            'ktp_number' => '3171012345678901',
            'id_card_path' => 'kyc/id-card.jpg',
        ]);

        $bank = BankAccount::create([
            'store_id' => $store->id,
            'bank_code' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Andi Pratama',
        ]);

        $this->assertSame('3171012345678901', $verification->fresh()->ktp_number);
        $this->assertSame('1234567890', $bank->fresh()->account_number);
        $this->assertNotSame('3171012345678901', DB::table('store_verifications')->where('id', $verification->id)->value('ktp_number'));
        $this->assertNotSame('1234567890', DB::table('bank_accounts')->where('id', $bank->id)->value('account_number'));
    }

    public function test_basic_relations_work(): void
    {
        $this->seed();

        $store = Store::with('products.variants', 'wallet', 'couriers')->where('slug', 'toko-andi-elektronik')->firstOrFail();
        $buyer = User::with('addresses')->where('email', 'buyer@marketplace.test')->firstOrFail();

        $this->assertCount(3, $store->products);
        $this->assertCount(4, $store->products->flatMap->variants);
        $this->assertNotNull($store->wallet);
        $this->assertCount(3, $store->couriers);
        $this->assertCount(1, $buyer->addresses);
        $this->assertTrue($buyer->addresses->first()->is_default);
    }

    public function test_wallet_ledger_is_immutable(): void
    {
        $this->seed();
        $wallet = StoreWallet::firstOrFail();

        $transaction = WalletTransaction::create([
            'store_wallet_id' => $wallet->id,
            'direction' => WalletDirection::Credit,
            'type' => WalletTransactionType::EscrowRelease,
            'amount' => 100000,
            'balance_before' => 0,
            'balance_after' => 100000,
        ]);

        $this->assertSame(WalletDirection::Credit, $transaction->fresh()->direction);

        try {
            $transaction->update(['amount' => 1]);
            $this->fail('Update ledger seharusnya ditolak.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        try {
            $transaction->delete();
            $this->fail('Delete ledger seharusnya ditolak.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }
    }
}
