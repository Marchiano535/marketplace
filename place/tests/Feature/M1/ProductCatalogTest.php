<?php

namespace Tests\Feature\M1;

use App\Domain\Catalog\ProductService;
use App\Enums\AdminRole;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use App\Policies\ProductPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function store(?User $owner = null, StoreStatus $status = StoreStatus::Active): Store
    {
        $owner ??= User::factory()->create();

        return Store::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Toko '.fake()->unique()->word(),
            'status' => $status,
        ]);
    }

    private function data(array $overrides = []): array
    {
        return [
            'name' => 'Produk Uji',
            'description' => 'Deskripsi produk',
            'condition' => 'new',
            'status' => 'active',
            'min_order' => 1,
            'weight_gram' => 500,
            'price' => 100000,
            'stock' => 10,
            ...$overrides,
        ];
    }

    public function test_create_without_variants_creates_one_default_variant_and_unique_slug(): void
    {
        $store = $this->store();
        $service = app(ProductService::class);

        $product = $service->create($store, $this->data([
            'name' => 'Smartphone X',
            'price' => '4500000',
            'stock' => '5',
        ]));

        $this->assertSame('smartphone-x', $product->slug);
        $this->assertSame(ProductStatus::Active, $product->status);
        $this->assertCount(1, $product->variants);
        $variant = $product->variants->first();
        $this->assertTrue($variant->is_default);
        $this->assertSame(4500000, $variant->price);
        $this->assertSame(5, $variant->stock);
        $this->assertSame(500, $variant->weight_gram);
        $this->assertNotSame('', $variant->sku);

        $second = $service->create($store, $this->data(['name' => 'Smartphone X']));
        $this->assertSame('smartphone-x-2', $second->slug);
        $this->assertNotSame($variant->sku, $second->variants->first()->sku);
    }

    public function test_price_stock_and_weight_inputs_are_validated(): void
    {
        $store = $this->store();
        $service = app(ProductService::class);

        foreach ([
            ['price' => 1000.5],
            ['price' => -1],
            ['stock' => -1],
            ['stock' => 1.5],
            ['weight_gram' => 0],
            ['min_order' => 0],
        ] as $invalid) {
            try {
                $service->create($store, $this->data(['name' => 'Invalid '.fake()->unique()->word(), ...$invalid]));
                $this->fail('Input tidak valid seharusnya ditolak: '.json_encode($invalid));
            } catch (DomainException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(0, Product::count());
    }

    public function test_multi_variants_sku_uniqueness_and_status_rules(): void
    {
        $store = $this->store();
        $service = app(ProductService::class);

        $product = $service->create($store, $this->data(['name' => 'Kaos']), [
            ['sku' => 'KAOS-M', 'options' => ['ukuran' => 'M'], 'price' => 75000, 'stock' => 5, 'is_default' => false],
            ['sku' => 'KAOS-L', 'options' => ['ukuran' => 'L'], 'price' => 80000, 'stock' => 3, 'is_default' => false],
            ['sku' => 'KAOS-XL', 'options' => ['ukuran' => 'XL'], 'price' => 85000, 'stock' => 2, 'is_default' => true],
        ]);

        $this->assertCount(3, $product->variants);
        $this->assertSame(1, $product->variants->where('is_default', true)->count());
        $this->assertSame('KAOS-XL', $product->variants->firstWhere('is_default', true)->sku);
        $this->assertSame(['ukuran' => 'M'], $product->variants->firstWhere('sku', 'KAOS-M')->options_json);

        try {
            $service->create($store, $this->data(['name' => 'Duplikat']), [
                ['sku' => 'DUP-1', 'price' => 1000, 'stock' => 1],
                ['sku' => 'DUP-1', 'price' => 1000, 'stock' => 1],
            ]);
            $this->fail('SKU duplikat dalam payload seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        try {
            $service->create($store, $this->data(['name' => 'Duplikat Global']), [
                ['sku' => 'KAOS-M', 'price' => 1000, 'stock' => 1],
            ]);
            $this->fail('SKU yang sudah dipakai seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        try {
            $service->create($store, $this->data(['name' => 'Banned Seller', 'status' => 'banned']));
            $this->fail('Seller seharusnya tidak bisa membuat produk banned.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $pendingStore = $this->store(null, StoreStatus::PendingReview);
        $draft = $service->create($pendingStore, $this->data(['name' => 'Draft Toko Pending']));
        $this->assertSame(ProductStatus::Draft, $draft->status);

        try {
            $service->update($draft, ['status' => 'active']);
            $this->fail('Produk toko pending seharusnya tidak bisa diaktifkan.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }
    }

    public function test_image_management_keeps_single_primary_and_cleans_files(): void
    {
        $store = $this->store();
        $service = app(ProductService::class);

        $product = $service->create($store, $this->data(['name' => 'Produk Bergambar']), [], [
            UploadedFile::fake()->image('satu.jpg'),
            UploadedFile::fake()->image('dua.png'),
        ]);

        $this->assertCount(2, $product->images);
        $first = $product->images->firstWhere('is_primary', true);
        $this->assertNotNull($first);
        $this->assertSame(0, $first->sort_order);
        $this->assertSame(1, $product->images->where('is_primary', true)->count());
        Storage::disk('public')->assertExists($first->path);

        $added = $service->addImages($product, [UploadedFile::fake()->image('tiga.webp')]);
        $third = $added->first();
        $this->assertFalse($third->is_primary);
        $this->assertSame(2, $third->sort_order);
        Storage::disk('public')->assertExists($third->path);

        $service->setPrimaryImage($product, $third);
        $reloaded = $product->fresh(['images']);
        $this->assertSame(1, $reloaded->images->where('is_primary', true)->count());
        $this->assertTrue($third->fresh()->is_primary);

        $second = $product->images()->where('id', '!=', $first->id)->where('id', '!=', $third->id)->firstOrFail();
        $service->reorderImages($product, [$third->id, $first->id, $second->id]);
        $ordered = $product->images()->orderBy('sort_order')->pluck('id')->all();
        $this->assertSame([$third->id, $first->id, $second->id], $ordered);

        $service->deleteImage($product, $third);
        $this->assertNull(ProductImage::find($third->id));
        Storage::disk('public')->assertMissing($third->path);
        Storage::disk('public')->assertExists($first->path);
        $remaining = $product->images()->get();
        $this->assertSame(1, $remaining->where('is_primary', true)->count());
        $this->assertTrue($first->fresh()->is_primary);

        try {
            $foreign = ProductImage::create([
                'product_id' => $this->store()->products()->create([
                    'name' => 'Lain',
                    'slug' => 'lain-'.fake()->unique()->numberBetween(1000, 9999),
                    'condition' => ProductCondition::New,
                    'status' => ProductStatus::Draft,
                    'min_order' => 1,
                    'weight_gram' => 100,
                ])->id,
                'path' => 'products/lain.jpg',
                'sort_order' => 0,
                'is_primary' => true,
            ]);
            $service->setPrimaryImage($product, $foreign);
            $this->fail('Gambar produk lain seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }
    }

    public function test_sync_variants_keeps_at_least_one_default_and_enforces_sku(): void
    {
        $store = $this->store();
        $service = app(ProductService::class);

        $product = $service->create($store, $this->data(['name' => 'Sepatu']), [
            ['sku' => 'SEPATU-40', 'price' => 200000, 'stock' => 5, 'is_default' => true],
            ['sku' => 'SEPATU-41', 'price' => 210000, 'stock' => 4, 'is_default' => false],
        ]);

        $keep = $product->variants->firstWhere('sku', 'SEPATU-40');
        $remove = $product->variants->firstWhere('sku', 'SEPATU-41');

        $service->syncVariants($product, [
            ['id' => $keep->id, 'sku' => 'SEPATU-40', 'price' => 225000, 'stock' => 7, 'is_default' => false],
            ['sku' => 'SEPATU-42', 'price' => 230000, 'stock' => 2, 'is_default' => true],
        ]);

        $variants = $product->fresh(['variants'])->variants;
        $this->assertCount(2, $variants);
        $this->assertNull(ProductVariant::find($remove->id));
        $this->assertSame(225000, $variants->firstWhere('id', $keep->id)->price);
        $this->assertSame(1, $variants->where('is_default', true)->count());
        $this->assertSame('SEPATU-42', $variants->firstWhere('is_default', true)->sku);

        $service->syncVariants($product, [
            ['sku' => 'SEPATU-43', 'price' => 240000, 'stock' => 1, 'is_default' => false],
        ]);
        $only = $product->fresh(['variants'])->variants;
        $this->assertCount(1, $only);
        $this->assertTrue($only->first()->is_default);

        try {
            $service->syncVariants($product, []);
            $this->fail('Sync varian kosong seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $other = $service->create($store, $this->data(['name' => 'Produk Lain']));
        $otherSku = $other->variants->first()->sku;

        try {
            $service->syncVariants($product, [
                ['sku' => $otherSku, 'price' => 1000, 'stock' => 1],
            ]);
            $this->fail('SKU milik produk lain seharusnya ditolak.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }
    }

    public function test_ownership_public_visibility_moderation_and_audit_log(): void
    {
        $owner = User::factory()->create();
        $otherSeller = User::factory()->create();
        $buyer = User::factory()->create();
        $store = $this->store($owner);
        $service = app(ProductService::class);
        $moderator = Admin::factory()->create(['role' => AdminRole::Moderator]);

        $active = $service->create($store, $this->data(['name' => 'Produk Publik']));
        $draft = $service->create($store, $this->data(['name' => 'Produk Draft', 'status' => 'draft']));

        $this->assertTrue(Gate::forUser($owner)->allows('update', $active));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $active));
        $this->assertTrue(Gate::forUser($owner)->allows('manageAssets', $active));
        $this->assertTrue(Gate::forUser($owner)->allows('manageVariants', $active));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('update', $active));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('delete', $active));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('manageAssets', $active));
        $this->assertFalse(Gate::forUser($otherSeller)->allows('manageVariants', $active));

        $policy = new ProductPolicy;
        $this->assertTrue($policy->view(null, $active));
        $this->assertFalse($policy->view(null, $draft));
        $this->assertTrue(Gate::forUser($buyer)->allows('view', $active));
        $this->assertFalse(Gate::forUser($buyer)->allows('view', $draft));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $draft));

        $store->update(['status' => StoreStatus::Suspended]);
        $this->assertFalse($policy->view(null, $active));
        $store->update(['status' => StoreStatus::Active]);

        $banned = $service->banProduct($active, $moderator, 'Barang terlarang');
        $this->assertSame(ProductStatus::Banned, $banned->status);
        $this->assertFalse($policy->view(null, $banned));

        try {
            $service->update($banned, ['status' => 'active']);
            $this->fail('Seller seharusnya tidak bisa mengaktifkan ulang produk banned.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $unbanned = $service->unbanProduct($banned, $moderator);
        $this->assertSame(ProductStatus::Active, $unbanned->status);

        $approved = $service->approveProduct($draft, $moderator);
        $this->assertSame(ProductStatus::Active, $approved->status);

        $logs = AuditLog::where('admin_id', $moderator->id)->orderBy('id')->get();
        $this->assertSame(['product.banned', 'product.unbanned', 'product.approved'], $logs->pluck('action')->all());
        $this->assertSame('Barang terlarang', $logs[0]->meta['reason']);

        $service->delete($unbanned);
        $this->assertSoftDeleted('products', ['id' => $unbanned->id]);
        $this->assertFalse($policy->view($buyer, $unbanned));
    }
}
