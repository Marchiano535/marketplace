<?php

namespace Tests\Feature\M1;

use App\Domain\Identity\AddressService;
use App\Exceptions\DomainException;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AddressManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'area_id' => 3171,
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district' => 'Kebayoran Baru',
            'postal_code' => '12190',
            'street_address' => 'Jl. Contoh No. 1',
            'label' => 'Rumah',
            ...$overrides,
        ];
    }

    public function test_crud_keeps_exactly_one_default_address(): void
    {
        $user = User::factory()->create();
        $service = app(AddressService::class);

        $first = $service->create($user, $this->payload());
        $this->assertTrue($first->is_default);

        $second = $service->create($user, $this->payload(['label' => 'Kantor']));
        $this->assertFalse($second->is_default);
        $this->assertTrue($first->fresh()->is_default);

        $third = $service->create($user, $this->payload(['label' => 'Kos', 'is_default' => true]));
        $this->assertTrue($third->is_default);
        $this->assertFalse($first->fresh()->is_default);
        $this->assertFalse($second->fresh()->is_default);

        $updated = $service->update($second, ['city' => 'Bandung', 'is_default' => true]);
        $this->assertSame('Bandung', $updated->city);
        $this->assertTrue($updated->is_default);
        $this->assertFalse($third->fresh()->is_default);

        $this->assertSame(3, $service->listForUser($user)->count());
        $this->assertSame($second->id, $service->listForUser($user)->first()->id);

        $service->setDefault($third);
        $this->assertTrue($third->fresh()->is_default);
        $this->assertFalse($second->fresh()->is_default);
        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_default', true)->count());

        $service->delete($third);
        $this->assertSame(1, Address::where('user_id', $user->id)->where('is_default', true)->count());
        $this->assertTrue($second->fresh()->is_default);

        $service->delete($second);
        $this->assertTrue($first->fresh()->is_default);

        $service->delete($first);
        $this->assertSame(0, Address::where('user_id', $user->id)->count());
    }

    public function test_address_service_rejects_invalid_required_fields(): void
    {
        $user = User::factory()->create();
        $service = app(AddressService::class);

        $this->expectException(DomainException::class);
        $service->create($user, $this->payload(['street_address' => '   ']));
    }

    public function test_address_policy_blocks_other_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $address = app(AddressService::class)->create($owner, $this->payload());

        $this->assertTrue(Gate::forUser($owner)->allows('view', $address));
        $this->assertTrue(Gate::forUser($owner)->allows('update', $address));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $address));
        $this->assertTrue(Gate::forUser($owner)->allows('setDefault', $address));

        $this->assertFalse(Gate::forUser($other)->allows('view', $address));
        $this->assertFalse(Gate::forUser($other)->allows('update', $address));
        $this->assertFalse(Gate::forUser($other)->allows('delete', $address));
        $this->assertFalse(Gate::forUser($other)->allows('setDefault', $address));
    }
}
