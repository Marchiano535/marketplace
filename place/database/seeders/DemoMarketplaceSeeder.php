<?php

namespace Database\Seeders;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Enums\VoucherDiscountType;
use App\Enums\VoucherOwnerType;
use App\Enums\VoucherTarget;
use App\Models\Address;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreCourier;
use App\Models\StoreWallet;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoMarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $electronics = Category::where('slug', 'handphone-tablet')->first() ?? Category::first();
        $fashion = Category::where('slug', 'pakaian-pria')->first() ?? Category::first();

        $sellers = [
            [
                'user' => ['username' => 'seller1', 'name' => 'Andi Pratama', 'email' => 'seller1@marketplace.test'],
                'store' => ['name' => 'Toko Andi Elektronik', 'slug' => 'toko-andi-elektronik', 'city' => 'Jakarta', 'origin_area_id' => 3171, 'description' => 'Gadget dan aksesori elektronik original.'],
                'products' => [
                    ['name' => 'Smartphone X 5G', 'slug' => 'smartphone-x-5g', 'price' => 4500000, 'category_id' => $electronics?->id, 'variants' => [
                        ['sku' => 'ANDI-SX5G-128-BLK', 'options' => ['warna' => 'Hitam', 'memori' => '128GB'], 'price' => 4500000, 'stock' => 10, 'is_default' => true],
                        ['sku' => 'ANDI-SX5G-256-BLU', 'options' => ['warna' => 'Biru', 'memori' => '256GB'], 'price' => 5200000, 'stock' => 8, 'is_default' => false],
                    ]],
                    ['name' => 'Power Bank 20000mAh', 'slug' => 'power-bank-20000mah', 'price' => 250000, 'category_id' => $electronics?->id],
                    ['name' => 'Earphone Bluetooth TWS', 'slug' => 'earphone-bluetooth-tws', 'price' => 180000, 'category_id' => $electronics?->id],
                ],
            ],
            [
                'user' => ['username' => 'seller2', 'name' => 'Siti Rahma', 'email' => 'seller2@marketplace.test'],
                'store' => ['name' => 'Toko Siti Fashion', 'slug' => 'toko-siti-fashion', 'city' => 'Bandung', 'origin_area_id' => 3578, 'description' => 'Pakaian pria dan wanita terbaru.'],
                'products' => [
                    ['name' => 'Kaos Polos Premium', 'slug' => 'kaos-polos-premium', 'price' => 75000, 'category_id' => $fashion?->id, 'variants' => [
                        ['sku' => 'SITI-KPP-M-HTM', 'options' => ['ukuran' => 'M', 'warna' => 'Hitam'], 'price' => 75000, 'stock' => 20, 'is_default' => true],
                        ['sku' => 'SITI-KPP-L-HTM', 'options' => ['ukuran' => 'L', 'warna' => 'Hitam'], 'price' => 75000, 'stock' => 15, 'is_default' => false],
                        ['sku' => 'SITI-KPP-L-PTH', 'options' => ['ukuran' => 'L', 'warna' => 'Putih'], 'price' => 75000, 'stock' => 12, 'is_default' => false],
                    ]],
                    ['name' => 'Jaket Denim Casual', 'slug' => 'jaket-denim-casual', 'price' => 275000, 'category_id' => $fashion?->id],
                    ['name' => 'Celana Chino Slim', 'slug' => 'celana-chino-slim', 'price' => 185000, 'category_id' => $fashion?->id],
                ],
            ],
        ];

        foreach ($sellers as $data) {
            $seller = User::updateOrCreate(
                ['email' => $data['user']['email']],
                [
                    'username' => $data['user']['username'],
                    'name' => $data['user']['name'],
                    'full_name' => $data['user']['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );

            $store = Store::updateOrCreate(
                ['slug' => $data['store']['slug']],
                [
                    'user_id' => $seller->id,
                    'name' => $data['store']['name'],
                    'description' => $data['store']['description'],
                    'origin_area_id' => $data['store']['origin_area_id'],
                    'city' => $data['store']['city'],
                    'status' => StoreStatus::Active,
                    'rating_avg' => 4.8,
                ],
            );

            StoreWallet::firstOrCreate(['store_id' => $store->id]);

            foreach (['jne', 'jnt', 'sicepat'] as $courier) {
                StoreCourier::updateOrCreate(
                    ['store_id' => $store->id, 'courier_code' => $courier],
                    ['is_active' => true],
                );
            }

            foreach ($data['products'] as $productData) {
                $product = Product::updateOrCreate(
                    ['slug' => $productData['slug']],
                    [
                        'store_id' => $store->id,
                        'category_id' => $productData['category_id'],
                        'name' => $productData['name'],
                        'description' => 'Produk demo '.$productData['name'],
                        'condition' => ProductCondition::New,
                        'status' => ProductStatus::Active,
                        'min_order' => 1,
                        'weight_gram' => 500,
                    ],
                );

                $variants = $productData['variants'] ?? [[
                    'sku' => strtoupper(Str::slug($productData['slug'])).'-DEFAULT',
                    'options' => null,
                    'price' => $productData['price'],
                    'stock' => 25,
                    'is_default' => true,
                ]];

                foreach ($variants as $variant) {
                    ProductVariant::updateOrCreate(
                        ['sku' => $variant['sku']],
                        [
                            'product_id' => $product->id,
                            'options_json' => $variant['options'],
                            'price' => $variant['price'],
                            'stock' => $variant['stock'],
                            'weight_gram' => 500,
                            'is_default' => $variant['is_default'],
                        ],
                    );
                }
            }
        }

        $buyer = User::updateOrCreate(
            ['email' => 'buyer@marketplace.test'],
            [
                'username' => 'buyer1',
                'name' => 'Budi Santoso',
                'full_name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'phone' => '081234567890',
            ],
        );

        Address::updateOrCreate(
            ['user_id' => $buyer->id, 'is_default' => true],
            [
                'recipient_name' => 'Budi Santoso',
                'phone' => '081234567890',
                'area_id' => 3171,
                'province' => 'DKI Jakarta',
                'city' => 'Jakarta Selatan',
                'district' => 'Kebayoran Baru',
                'postal_code' => '12190',
                'street_address' => 'Jl. Contoh No. 1',
                'label' => 'Rumah',
            ],
        );

        Voucher::updateOrCreate(
            ['code' => 'PLATFORMHEMAT'],
            [
                'owner_type' => VoucherOwnerType::Platform,
                'store_id' => null,
                'target' => VoucherTarget::Product,
                'discount_type' => VoucherDiscountType::Fixed,
                'value' => 20000,
                'min_spend' => 100000,
                'quota' => 100,
                'per_user_limit' => 1,
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addMonth(),
                'is_active' => true,
            ],
        );

        $firstStore = Store::where('slug', 'toko-andi-elektronik')->first();
        if ($firstStore) {
            Voucher::updateOrCreate(
                ['code' => 'TOKOANDI10RB'],
                [
                    'owner_type' => VoucherOwnerType::Store,
                    'store_id' => $firstStore->id,
                    'target' => VoucherTarget::Product,
                    'discount_type' => VoucherDiscountType::Fixed,
                    'value' => 10000,
                    'min_spend' => 50000,
                    'quota' => 50,
                    'per_user_limit' => 1,
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addMonth(),
                    'is_active' => true,
                ],
            );
        }

        Banner::updateOrCreate(
            ['title' => 'Promo Spesial Marketplace'],
            ['image_path' => 'banners/demo-1.jpg', 'sort_order' => 1, 'is_active' => true],
        );
        Banner::updateOrCreate(
            ['title' => 'Gratis Ongkir Terbatas'],
            ['image_path' => 'banners/demo-2.jpg', 'sort_order' => 2, 'is_active' => true],
        );
    }
}
