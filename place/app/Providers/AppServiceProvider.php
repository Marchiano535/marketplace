<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Contracts\ShippingProviderInterface;
use App\Domain\Payments\Adapters\MockPaymentGateway;
use App\Domain\Shipping\Adapters\MockShippingProvider;
use App\Models\Address;
use App\Models\Product;
use App\Models\Store;
use App\Policies\AddressPolicy;
use App\Policies\ProductPolicy;
use App\Policies\StorePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, MockPaymentGateway::class);
        $this->app->bind(ShippingProviderInterface::class, MockShippingProvider::class);

        if ($this->app->environment('production')) {
            $this->app->bind('path.public', function () {
                return realpath(base_path('../public_html'));
            });
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Disable lazy loading in production to prevent N+1 queries
        Model::preventLazyLoading(! $this->app->isProduction());

        // Use Bootstrap for pagination
        Paginator::useBootstrap();

        Gate::policy(Address::class, AddressPolicy::class);
        Gate::policy(Store::class, StorePolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
    }
}
