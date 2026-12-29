<?php

namespace App\Domain\Identity;

use App\Exceptions\DomainException;
use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AddressService
{
    private const FILLABLE = [
        'recipient_name',
        'phone',
        'area_id',
        'province',
        'city',
        'district',
        'postal_code',
        'street_address',
        'label',
    ];

    public function listForUser(User $user): Collection
    {
        return $user->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Address
    {
        $attributes = $this->attributes($data);
        $this->assertRequired($attributes, true);

        return DB::transaction(function () use ($user, $attributes, $data) {
            $hasExisting = Address::where('user_id', $user->id)->lockForUpdate()->exists();
            $makeDefault = ! $hasExisting || filter_var($data['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($makeDefault && $hasExisting) {
                Address::where('user_id', $user->id)->update(['is_default' => false]);
            }

            return $user->addresses()->create([
                ...$attributes,
                'is_default' => $makeDefault,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Address $address, array $data): Address
    {
        $attributes = $this->attributes($data);
        $this->assertRequired($attributes, false);

        return DB::transaction(function () use ($address, $attributes, $data) {
            $address->update($attributes);

            // Unsetting default is intentionally ignored: every user keeps one default while having addresses.
            if (filter_var($data['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $this->promote($address);
            }

            return $address->refresh();
        });
    }

    public function setDefault(Address $address): Address
    {
        return DB::transaction(function () use ($address) {
            $this->promote($address);

            return $address->refresh();
        });
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address) {
            $userId = $address->user_id;
            $wasDefault = (bool) $address->is_default;

            $address->delete();

            if ($wasDefault) {
                $next = Address::where('user_id', $userId)->orderByDesc('id')->first();
                $next?->update(['is_default' => true]);
            }
        });
    }

    private function promote(Address $address): void
    {
        Address::where('user_id', $address->user_id)
            ->whereKeyNot($address->id)
            ->update(['is_default' => false]);

        // Query update avoids Eloquent skipping the save when the in-memory flag is stale.
        Address::whereKey($address->id)->update(['is_default' => true]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $attributes = Arr::only($data, self::FILLABLE);

        if (array_key_exists('area_id', $attributes)) {
            $areaId = filter_var($attributes['area_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($areaId === false) {
                throw new DomainException('Area pengiriman tidak valid.');
            }
            $attributes['area_id'] = $areaId;
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertRequired(array $attributes, bool $creating): void
    {
        $required = ['recipient_name', 'phone', 'area_id', 'street_address'];

        foreach ($required as $field) {
            if ($creating && ! array_key_exists($field, $attributes)) {
                throw new DomainException("Field {$field} wajib diisi.");
            }

            if (array_key_exists($field, $attributes)) {
                $value = $attributes[$field];
                if ($value === null || (is_string($value) && trim($value) === '')) {
                    throw new DomainException("Field {$field} wajib diisi.");
                }
            }
        }
    }
}
