<?php

namespace App\Domain\Stores;

use App\Domain\Platform\AuditLogService;
use App\Domain\Support\UploadedFileValidator;
use App\Enums\StoreStatus;
use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\BankAccount;
use App\Models\Store;
use App\Models\StoreVerification;
use App\Models\StoreWallet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StoreService
{
    public const PUBLIC_DISK = 'public';

    public const PRIVATE_DISK = 'local';

    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function openStore(User $user, array $data, ?UploadedFile $logo = null, ?UploadedFile $banner = null): Store
    {
        if (Store::withTrashed()->where('user_id', $user->id)->exists()) {
            throw new DomainException('User sudah memiliki toko.');
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new DomainException('Nama toko wajib diisi.');
        }

        $originAreaId = $this->positiveInt($data['origin_area_id'] ?? null, 'Area asal');
        $courierCodes = $this->normalizeCourierCodes($data['courier_codes'] ?? $data['couriers'] ?? []);

        if ($logo) {
            UploadedFileValidator::assertImage($logo, 'Logo toko');
        }
        if ($banner) {
            UploadedFileValidator::assertImage($banner, 'Banner toko');
        }

        $storedPaths = [];
        try {
            $logoPath = $logo ? $this->storeImage($logo, 'stores/logos', 'Logo toko') : null;
            if ($logoPath) {
                $storedPaths[] = $logoPath;
            }

            $bannerPath = $banner ? $this->storeImage($banner, 'stores/banners', 'Banner toko') : null;
            if ($bannerPath) {
                $storedPaths[] = $bannerPath;
            }

            return DB::transaction(function () use ($user, $data, $name, $originAreaId, $courierCodes, $logoPath, $bannerPath) {
                $store = Store::create([
                    'user_id' => $user->id,
                    'name' => $name,
                    'slug' => $this->uniqueSlug($name),
                    'description' => $data['description'] ?? null,
                    'logo_path' => $logoPath,
                    'banner_path' => $bannerPath,
                    'origin_area_id' => $originAreaId,
                    'city' => $data['city'] ?? null,
                    'status' => StoreStatus::PendingReview,
                    'is_holiday' => false,
                ]);

                StoreWallet::create(['store_id' => $store->id]);
                $this->syncCourierRows($store, $courierCodes);

                return $store->fresh(['wallet', 'couriers']);
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk(self::PUBLIC_DISK)->delete($path);
            }

            throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(Store $store, array $data, ?UploadedFile $logo = null, ?UploadedFile $banner = null): Store
    {
        $attributes = [];

        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                throw new DomainException('Nama toko wajib diisi.');
            }
            $attributes['name'] = $name;
        }

        if (array_key_exists('description', $data)) {
            $attributes['description'] = $data['description'];
        }

        if (array_key_exists('origin_area_id', $data)) {
            $attributes['origin_area_id'] = $this->positiveInt($data['origin_area_id'], 'Area asal');
        }

        if (array_key_exists('city', $data)) {
            $attributes['city'] = $data['city'];
        }

        if ($logo) {
            UploadedFileValidator::assertImage($logo, 'Logo toko');
        }
        if ($banner) {
            UploadedFileValidator::assertImage($banner, 'Banner toko');
        }

        $newPaths = [];
        $oldPaths = [];

        try {
            if ($logo) {
                $attributes['logo_path'] = $this->storeImage($logo, 'stores/logos', 'Logo toko');
                $newPaths[] = $attributes['logo_path'];
                $oldPaths[] = $store->logo_path;
            }

            if ($banner) {
                $attributes['banner_path'] = $this->storeImage($banner, 'stores/banners', 'Banner toko');
                $newPaths[] = $attributes['banner_path'];
                $oldPaths[] = $store->banner_path;
            }

            DB::transaction(fn () => $store->update($attributes));
        } catch (Throwable $e) {
            foreach ($newPaths as $path) {
                Storage::disk(self::PUBLIC_DISK)->delete($path);
            }

            throw $e;
        }

        foreach (array_filter($oldPaths) as $path) {
            Storage::disk(self::PUBLIC_DISK)->delete($path);
        }

        return $store->refresh();
    }

    /**
     * @param  array<int, string>  $courierCodes
     */
    public function syncCouriers(Store $store, array $courierCodes): void
    {
        $codes = $this->normalizeCourierCodes($courierCodes);

        DB::transaction(fn () => $this->syncCourierRows($store, $codes));
    }

    public function setHolidayMode(Store $store, bool $isHoliday): Store
    {
        if (! in_array($store->status, [StoreStatus::Active, StoreStatus::Holiday], true)) {
            throw new DomainException('Mode libur hanya dapat diatur untuk toko yang aktif.');
        }

        $store->update([
            'status' => $isHoliday ? StoreStatus::Holiday : StoreStatus::Active,
            'is_holiday' => $isHoliday,
        ]);

        return $store->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitVerification(Store $store, array $data, UploadedFile $ktpDocument): StoreVerification
    {
        $ktpNumber = trim((string) ($data['ktp_number'] ?? ''));
        if ($ktpNumber === '') {
            throw new DomainException('Nomor KTP wajib diisi.');
        }

        UploadedFileValidator::assertKycDocument($ktpDocument, 'Dokumen KTP');

        $selfie = $data['selfie'] ?? null;
        if ($selfie !== null && ! $selfie instanceof UploadedFile) {
            throw new DomainException('File selfie tidak valid.');
        }
        if ($selfie) {
            UploadedFileValidator::assertImage($selfie, 'Selfie KYC');
        }

        $bankData = $this->bankData($data);

        $newPaths = [];
        $oldPaths = [];

        try {
            $idCardPath = $ktpDocument->store('kyc/'.$store->id, self::PRIVATE_DISK);
            if ($idCardPath === false) {
                throw new DomainException('Dokumen KTP gagal disimpan.');
            }
            $newPaths[] = $idCardPath;

            $selfiePath = null;
            if ($selfie) {
                $selfiePath = $selfie->store('kyc/'.$store->id, self::PRIVATE_DISK);
                if ($selfiePath === false) {
                    throw new DomainException('Selfie KYC gagal disimpan.');
                }
                $newPaths[] = $selfiePath;
            }

            $verification = DB::transaction(function () use ($store, $ktpNumber, $idCardPath, $selfiePath, $bankData, &$oldPaths) {
                $existing = StoreVerification::where('store_id', $store->id)->orderByDesc('id')->first();

                if ($existing) {
                    $oldPaths[] = $existing->id_card_path;
                    $oldPaths[] = $existing->selfie_path;
                }

                $verification = StoreVerification::updateOrCreate(
                    ['store_id' => $store->id],
                    [
                        'ktp_number' => $ktpNumber,
                        'id_card_path' => $idCardPath,
                        'selfie_path' => $selfiePath,
                        'status' => 'pending',
                        'reject_reason' => null,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                    ],
                );

                if ($bankData !== null) {
                    $bank = $store->bankAccounts()->orderByDesc('is_primary')->orderBy('id')->first();

                    if ($bank) {
                        $bank->update($bankData);
                    } else {
                        BankAccount::create([
                            'store_id' => $store->id,
                            ...$bankData,
                            'is_primary' => true,
                        ]);
                    }
                }

                return $verification->refresh();
            });
        } catch (Throwable $e) {
            foreach ($newPaths as $path) {
                Storage::disk(self::PRIVATE_DISK)->delete($path);
            }

            throw $e;
        }

        foreach (array_filter($oldPaths) as $path) {
            Storage::disk(self::PRIVATE_DISK)->delete($path);
        }

        return $verification;
    }

    public function approveStore(Store $store, Admin $admin): Store
    {
        return DB::transaction(function () use ($store, $admin) {
            $previous = $this->statusValue($store->status);

            $store->update(['status' => StoreStatus::Active]);

            $verification = StoreVerification::where('store_id', $store->id)->orderByDesc('id')->first();
            if ($verification) {
                $verification->update([
                    'status' => 'approved',
                    'reject_reason' => null,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);
            }

            $this->audit->log($admin, 'store.approved', $store, ['previous_status' => $previous]);

            return $store->fresh(['wallet', 'couriers', 'verification']);
        });
    }

    public function rejectStore(Store $store, Admin $admin, string $reason): Store
    {
        $reason = $this->requiredReason($reason, 'Alasan penolakan');

        return DB::transaction(function () use ($store, $admin, $reason) {
            $previous = $this->statusValue($store->status);

            $store->update(['status' => StoreStatus::Rejected]);

            $verification = StoreVerification::where('store_id', $store->id)->orderByDesc('id')->first();
            if ($verification) {
                $verification->update([
                    'status' => 'rejected',
                    'reject_reason' => $reason,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);
            }

            $this->audit->log($admin, 'store.rejected', $store, [
                'previous_status' => $previous,
                'reason' => $reason,
            ]);

            return $store->fresh(['wallet', 'couriers', 'verification']);
        });
    }

    public function suspendStore(Store $store, Admin $admin, string $reason): Store
    {
        $reason = $this->requiredReason($reason, 'Alasan penangguhan');

        return DB::transaction(function () use ($store, $admin, $reason) {
            $previous = $this->statusValue($store->status);

            $store->update(['status' => StoreStatus::Suspended]);

            $this->audit->log($admin, 'store.suspended', $store, [
                'previous_status' => $previous,
                'reason' => $reason,
            ]);

            return $store->fresh(['wallet', 'couriers', 'verification']);
        });
    }

    public function restoreStore(Store $store, Admin $admin): Store
    {
        return DB::transaction(function () use ($store, $admin) {
            $previous = $this->statusValue($store->status);

            $store->update(['status' => StoreStatus::Active]);

            $this->audit->log($admin, 'store.restored', $store, ['previous_status' => $previous]);

            return $store->fresh(['wallet', 'couriers', 'verification']);
        });
    }

    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'toko';
        $candidate = $slug;
        $suffix = 2;

        while (Store::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }

    /**
     * @param  array<int, string>  $codes
     */
    private function syncCourierRows(Store $store, array $codes): void
    {
        $store->couriers()->update(['is_active' => false]);

        foreach ($codes as $code) {
            $store->couriers()->updateOrCreate(
                ['courier_code' => $code],
                ['is_active' => true],
            );
        }
    }

    /**
     * @return array<int, string>
     */
    private function normalizeCourierCodes(mixed $courierCodes): array
    {
        if (! is_array($courierCodes)) {
            throw new DomainException('Daftar kurir tidak valid.');
        }

        $codes = [];
        foreach ($courierCodes as $code) {
            if (! is_string($code)) {
                throw new DomainException('Kode kurir tidak valid.');
            }

            $normalized = strtolower(trim($code));
            if ($normalized === '') {
                continue;
            }
            if (! preg_match('/^[a-z0-9_-]{1,50}$/', $normalized)) {
                throw new DomainException('Kode kurir tidak valid.');
            }

            $codes[] = $normalized;
        }

        return array_values(array_unique($codes));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{bank_code: string, account_number: string, account_holder_name: string}|null
     */
    private function bankData(array $data): ?array
    {
        $keys = ['bank_code', 'account_number', 'account_holder_name'];
        $present = array_filter($keys, fn (string $key) => isset($data[$key]) && trim((string) $data[$key]) !== '');

        if ($present === []) {
            return null;
        }

        $bank = [];
        foreach ($keys as $key) {
            $value = trim((string) ($data[$key] ?? ''));
            if ($value === '') {
                throw new DomainException('Data rekening bank harus diisi lengkap.');
            }
            $bank[$key] = $value;
        }

        return $bank;
    }

    private function storeImage(UploadedFile $file, string $directory, string $label): string
    {
        $path = $file->store($directory, self::PUBLIC_DISK);
        if ($path === false) {
            throw new DomainException("{$label} gagal disimpan.");
        }

        return $path;
    }

    private function positiveInt(mixed $value, string $label): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($int === false) {
            throw new DomainException("{$label} tidak valid.");
        }

        return $int;
    }

    private function requiredReason(string $reason, string $label): string
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException("{$label} wajib diisi.");
        }

        return $reason;
    }

    private function statusValue(mixed $status): string
    {
        return $status instanceof StoreStatus ? $status->value : (string) $status;
    }
}
