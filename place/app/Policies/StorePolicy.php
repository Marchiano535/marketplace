<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    public function view(User $user, Store $store): bool
    {
        return $this->owns($user, $store);
    }

    public function update(User $user, Store $store): bool
    {
        return $this->owns($user, $store);
    }

    public function syncCouriers(User $user, Store $store): bool
    {
        return $this->owns($user, $store);
    }

    public function setHolidayMode(User $user, Store $store): bool
    {
        return $this->owns($user, $store);
    }

    public function submitVerification(User $user, Store $store): bool
    {
        return $this->owns($user, $store);
    }

    public function manageProducts(User $user, Store $store): bool
    {
        return $this->owns($user, $store);
    }

    public function canPurchaseFrom(User $user, Store $store): bool
    {
        return (int) $store->user_id !== (int) $user->id;
    }

    private function owns(User $user, Store $store): bool
    {
        return (int) $store->user_id === (int) $user->id;
    }
}
