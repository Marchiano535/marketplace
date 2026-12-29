<?php

namespace Tests\Feature\M1;

use App\Domain\Stores\StoreService;
use App\Enums\AdminRole;
use App\Enums\StoreStatus;
use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\Store;
use App\Models\StoreVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreOnboardingKycTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function storePayload(array $overrides = []): array
    {
        return [
            'name' => 'Toko Andi',
            'description' => 'Toko elektronik',
            'origin_area_id' => 3171,
            'city' => 'Jakarta',
            'courier_codes' => ['JNE', 'jne', 'sicepat'],
            ...$overrides,
        ];
    }

    private function pdf(string $name = 'ktp.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF",
        );
    }

    public function test_open_store_creates_wallet_couriers_and_public_files(): void
    {
        $seller = User::factory()->create();
        $logo = UploadedFile::fake()->image('logo.jpg', 100, 100);
        $banner = UploadedFile::fake()->image('banner.png', 300, 100);

        $store = app(StoreService::class)->openStore($seller, $this->storePayload(), $logo, $banner);

        $this->assertSame('toko-andi', $store->slug);
        $this->assertSame(StoreStatus::PendingReview, $store->status);
        $this->assertNotNull($store->wallet);
        $this->assertSame(0, (int) $store->wallet->available_balance);
        $this->assertEqualsCanonicalizing(['jne', 'sicepat'], $store->couriers->pluck('courier_code')->all());
        $this->assertTrue($store->couriers->every(fn ($courier) => $courier->is_active));

        Storage::disk('public')->assertExists($store->logo_path);
        Storage::disk('public')->assertExists($store->banner_path);
        Storage::disk('local')->assertMissing($store->logo_path);

        $oldLogoPath = $store->logo_path;
        $oldBannerPath = $store->banner_path;

        $updated = app(StoreService::class)->updateProfile(
            $store,
            ['name' => 'Toko Andi Baru', 'city' => 'Depok'],
            UploadedFile::fake()->image('logo2.webp', 100, 100),
            UploadedFile::fake()->image('banner2.jpg', 300, 100),
        );

        $this->assertSame('Toko Andi Baru', $updated->name);
        $this->assertSame('toko-andi', $updated->slug);
        Storage::disk('public')->assertMissing($oldLogoPath);
        Storage::disk('public')->assertMissing($oldBannerPath);
        Storage::disk('public')->assertExists($updated->logo_path);
        Storage::disk('public')->assertExists($updated->banner_path);
    }

    public function test_user_can_only_own_one_store_even_after_soft_delete_and_slug_is_unique(): void
    {
        $service = app(StoreService::class);
        $sellerA = User::factory()->create();
        $sellerB = User::factory()->create();

        $store = $service->openStore($sellerA, $this->storePayload());

        try {
            $service->openStore($sellerA, $this->storePayload(['name' => 'Toko Kedua']));
            $this->fail('User yang sudah punya toko seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $store->delete();

        try {
            $service->openStore($sellerA, $this->storePayload(['name' => 'Toko Ketiga']));
            $this->fail('User dengan toko soft-deleted seharusnya tetap ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $second = $service->openStore($sellerB, $this->storePayload());
        $this->assertSame('toko-andi-2', $second->slug);
        $this->assertSame(1, Store::withTrashed()->where('user_id', $sellerA->id)->count());
    }

    public function test_sync_couriers_deactivates_removed_couriers(): void
    {
        $seller = User::factory()->create();
        $service = app(StoreService::class);
        $store = $service->openStore($seller, $this->storePayload());

        $service->syncCouriers($store, ['jne', 'jnt']);

        $couriers = $store->couriers()->get()->keyBy('courier_code');
        $this->assertTrue($couriers['jne']->is_active);
        $this->assertTrue($couriers['jnt']->is_active);
        $this->assertFalse($couriers['sicepat']->is_active);

        $service->syncCouriers($store, ['sicepat']);
        $couriers = $store->couriers()->get()->keyBy('courier_code');
        $this->assertFalse($couriers['jne']->is_active);
        $this->assertFalse($couriers['jnt']->is_active);
        $this->assertTrue($couriers['sicepat']->is_active);
    }

    public function test_kyc_is_stored_privately_and_sensitive_data_is_encrypted(): void
    {
        $seller = User::factory()->create();
        $service = app(StoreService::class);
        $store = $service->openStore($seller, $this->storePayload());

        $verification = $service->submitVerification($store, [
            'ktp_number' => '3171012345678901',
            'bank_code' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Andi Pratama',
        ], $this->pdf());

        $this->assertSame('pending', $verification->status);
        $this->assertSame('3171012345678901', $verification->ktp_number);
        $this->assertNotSame(
            '3171012345678901',
            DB::table('store_verifications')->where('id', $verification->id)->value('ktp_number'),
        );

        $this->assertStringStartsWith('kyc/'.$store->id.'/', $verification->id_card_path);
        Storage::disk('local')->assertExists($verification->id_card_path);
        Storage::disk('public')->assertMissing($verification->id_card_path);

        $bank = BankAccount::where('store_id', $store->id)->firstOrFail();
        $this->assertSame('Andi Pratama', $bank->account_holder_name);
        $this->assertSame('1234567890', $bank->account_number);
        $this->assertTrue($bank->is_primary);
        $this->assertNotSame(
            '1234567890',
            DB::table('bank_accounts')->where('id', $bank->id)->value('account_number'),
        );

        $oldPath = $verification->id_card_path;
        $resubmitted = $service->submitVerification($store, ['ktp_number' => '3171012345678902'], $this->pdf('ktp-baru.pdf'));

        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($resubmitted->id_card_path);
        $this->assertSame(1, StoreVerification::where('store_id', $store->id)->count());
        $this->assertSame(1, BankAccount::where('store_id', $store->id)->count());
    }

    public function test_kyc_rejects_invalid_file_type_without_storing_anything(): void
    {
        $seller = User::factory()->create();
        $service = app(StoreService::class);
        $store = $service->openStore($seller, $this->storePayload());

        try {
            $service->submitVerification(
                $store,
                ['ktp_number' => '3171012345678901'],
                UploadedFile::fake()->create('ktp.txt', 10, 'text/plain'),
            );
            $this->fail('File KYC bertipe tidak diizinkan seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $this->assertSame(0, StoreVerification::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_kyc_document_endpoint_enforces_admin_roles(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $service = app(StoreService::class);
        $store = $service->openStore($seller, $this->storePayload());
        $service->submitVerification($store, ['ktp_number' => '3171012345678901'], $this->pdf());

        $url = route('admin.stores.kyc-document', $store);

        $this->get($url)->assertRedirect(route('admin.login'));
        $this->actingAs($buyer)->get($url)->assertRedirect(route('admin.login'));
        $this->actingAs($seller)->get($url)->assertRedirect(route('admin.login'));

        $finance = Admin::factory()->create(['role' => AdminRole::Finance]);
        $cs = Admin::factory()->create(['role' => AdminRole::Cs]);
        $moderator = Admin::factory()->create(['role' => AdminRole::Moderator]);
        $superAdmin = Admin::factory()->create(['role' => AdminRole::SuperAdmin]);
        $inactiveModerator = Admin::factory()->create(['role' => AdminRole::Moderator, 'is_active' => false]);

        $this->actingAs($finance, 'admin')->get($url)->assertForbidden();
        $this->actingAs($cs, 'admin')->get($url)->assertForbidden();
        $this->actingAs($inactiveModerator, 'admin')->get($url)->assertForbidden();
        $this->actingAs($moderator, 'admin')->get($url)->assertOk();
        $this->actingAs($superAdmin, 'admin')->get($url)->assertOk();
    }

    public function test_admin_moderation_actions_update_status_and_audit_log(): void
    {
        $service = app(StoreService::class);
        $moderator = Admin::factory()->create(['role' => AdminRole::Moderator]);

        $sellerA = User::factory()->create();
        $storeA = $service->openStore($sellerA, $this->storePayload());
        $service->submitVerification($storeA, ['ktp_number' => '3171012345678901'], $this->pdf());
        $approved = $service->approveStore($storeA, $moderator);

        $this->assertSame(StoreStatus::Active, $approved->status);
        $this->assertSame('approved', $approved->verification->status);
        $this->assertSame($moderator->id, $approved->verification->reviewed_by);

        $sellerB = User::factory()->create();
        $storeB = $service->openStore($sellerB, $this->storePayload(['name' => 'Toko B']));
        $service->submitVerification($storeB, ['ktp_number' => '3171012345678902'], $this->pdf());
        $rejected = $service->rejectStore($storeB, $moderator, 'Dokumen KTP buram');

        $this->assertSame(StoreStatus::Rejected, $rejected->status);
        $this->assertSame('rejected', $rejected->verification->status);
        $this->assertSame('Dokumen KTP buram', $rejected->verification->reject_reason);

        $suspended = $service->suspendStore($approved, $moderator, 'Melanggar kebijakan');
        $this->assertSame(StoreStatus::Suspended, $suspended->status);

        $restored = $service->restoreStore($suspended, $moderator);
        $this->assertSame(StoreStatus::Active, $restored->status);

        $logs = AuditLog::where('admin_id', $moderator->id)->orderBy('id')->get();
        $this->assertSame(
            ['store.approved', 'store.rejected', 'store.suspended', 'store.restored'],
            $logs->pluck('action')->all(),
        );
        $this->assertSame('Melanggar kebijakan', $logs[2]->meta['reason']);
        $this->assertSame('Dokumen KTP buram', $logs[1]->meta['reason']);
    }

    public function test_policies_block_other_sellers_and_owner_cannot_buy_from_own_store(): void
    {
        $service = app(StoreService::class);
        $owner = User::factory()->create();
        $otherSeller = User::factory()->create();
        $buyer = User::factory()->create();
        $store = $service->openStore($owner, $this->storePayload());

        $this->assertTrue(Gate::forUser($owner)->allows('update', $store));
        $this->assertTrue(Gate::forUser($owner)->allows('syncCouriers', $store));
        $this->assertTrue(Gate::forUser($owner)->allows('setHolidayMode', $store));
        $this->assertTrue(Gate::forUser($owner)->allows('submitVerification', $store));
        $this->assertTrue(Gate::forUser($owner)->allows('manageProducts', $store));

        $this->assertFalse(Gate::forUser($otherSeller)->allows('update', $store));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('syncCouriers', $store));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('setHolidayMode', $store));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('submitVerification', $store));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('manageProducts', $store));

        $this->assertFalse(Gate::forUser($owner)->allows('canPurchaseFrom', $store));
        $this->assertTrue(Gate::forUser($buyer)->allows('canPurchaseFrom', $store));
    }

    public function test_holiday_mode_only_for_active_or_holiday_store(): void
    {
        $service = app(StoreService::class);
        $seller = User::factory()->create();
        $moderator = Admin::factory()->create(['role' => AdminRole::Moderator]);
        $store = $service->openStore($seller, $this->storePayload());

        try {
            $service->setHolidayMode($store, true);
            $this->fail('Toko pending seharusnya tidak bisa masuk mode libur.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $store = $service->approveStore($store, $moderator);
        $holiday = $service->setHolidayMode($store, true);
        $this->assertSame(StoreStatus::Holiday, $holiday->status);
        $this->assertTrue($holiday->is_holiday);

        $active = $service->setHolidayMode($holiday, false);
        $this->assertSame(StoreStatus::Active, $active->status);
        $this->assertFalse($active->is_holiday);
    }
}
