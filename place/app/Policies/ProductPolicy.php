<?php

namespace App\Policies;

use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function view(?User $user, Product $product): bool
    {
        if ($product->trashed()) {
            return false;
        }

        if ($user && $this->ownsStore($user, $product)) {
            return true;
        }

        return $product->status === ProductStatus::Active
            && $product->store()->where('status', StoreStatus::Active->value)->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Product $product): bool
    {
        return $this->ownsStore($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->ownsStore($user, $product);
    }

    public function manageAssets(User $user, Product $product): bool
    {
        return $this->ownsStore($user, $product);
    }

    public function manageVariants(User $user, Product $product): bool
    {
        return $this->ownsStore($user, $product);
    }

    private function ownsStore(User $user, Product $product): bool
    {
        return $product->store()->where('user_id', $user->id)->exists();
    }
}
