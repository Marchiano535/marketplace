<?php

namespace App\Domain\Catalog;

use App\Domain\Platform\AuditLogService;
use App\Domain\Support\UploadedFileValidator;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProductService
{
    private const PUBLIC_DISK = 'public';

    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $variants
     * @param  array<int, UploadedFile>  $images
     */
    public function create(Store $store, array $data, array $variants = [], array $images = []): Product
    {
        $name = $this->requiredName($data['name'] ?? null);
        $weight = $this->intAtLeast($data['weight_gram'] ?? null, 1, 'Berat produk');
        $minOrder = $this->intAtLeast($data['min_order'] ?? 1, 1, 'Minimal order');
        $condition = $this->normalizeCondition($data['condition'] ?? null);
        $requestedStatus = $this->normalizeStatus($data['status'] ?? ProductStatus::Draft);

        if ($requestedStatus === ProductStatus::Banned) {
            throw new DomainException('Seller tidak dapat mengatur produk menjadi banned.');
        }

        $status = $store->status === StoreStatus::Active ? $requestedStatus : ProductStatus::Draft;
        $categoryId = $this->categoryId($data['category_id'] ?? null);

        if ($variants === []) {
            $variants = [[
                'sku' => $data['sku'] ?? null,
                'options_json' => null,
                'price' => $data['price'] ?? null,
                'stock' => $data['stock'] ?? 0,
                'weight_gram' => $weight,
                'is_default' => true,
            ]];
        }

        $normalizedVariants = $this->normalizeNewVariants($name, $variants, $weight);
        $productImages = array_values($images);

        foreach ($productImages as $image) {
            if (! $image instanceof UploadedFile) {
                throw new DomainException('File gambar produk tidak valid.');
            }
            UploadedFileValidator::assertImage($image, 'Gambar produk');
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($store, $name, $data, $weight, $minOrder, $condition, $status, $categoryId, $normalizedVariants, $productImages, &$storedPaths) {
                $product = Product::create([
                    'store_id' => $store->id,
                    'category_id' => $categoryId,
                    'name' => $name,
                    'slug' => $this->uniqueSlug($name),
                    'description' => $data['description'] ?? null,
                    'condition' => $condition,
                    'status' => $status,
                    'min_order' => $minOrder,
                    'weight_gram' => $weight,
                ]);

                foreach ($normalizedVariants as $variant) {
                    $product->variants()->create($variant);
                }

                $order = 0;
                foreach ($productImages as $image) {
                    $path = $image->store('products/'.$product->id, self::PUBLIC_DISK);
                    if ($path === false) {
                        throw new DomainException('Gambar produk gagal disimpan.');
                    }
                    $storedPaths[] = $path;

                    $product->images()->create([
                        'path' => $path,
                        'sort_order' => $order,
                        'is_primary' => $order === 0,
                    ]);
                    $order++;
                }

                return $this->loadProduct($product);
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
    public function update(Product $product, array $data): Product
    {
        $attributes = [];

        if (array_key_exists('status', $data)) {
            $status = $this->normalizeStatus($data['status']);

            if ($product->status === ProductStatus::Banned) {
                throw new DomainException('Produk yang diblokir tidak dapat diubah statusnya oleh seller.');
            }

            if ($status === ProductStatus::Banned) {
                throw new DomainException('Seller tidak dapat mengatur produk menjadi banned.');
            }

            if ($status === ProductStatus::Active && ! $this->storeIsActive($product)) {
                throw new DomainException('Produk hanya dapat diaktifkan jika toko sudah aktif.');
            }

            $attributes['status'] = $status;
        }

        if (array_key_exists('name', $data)) {
            $attributes['name'] = $this->requiredName($data['name']);
        }

        if (array_key_exists('category_id', $data)) {
            $attributes['category_id'] = $this->categoryId($data['category_id']);
        }

        if (array_key_exists('description', $data)) {
            $attributes['description'] = $data['description'];
        }

        if (array_key_exists('condition', $data)) {
            $attributes['condition'] = $this->normalizeCondition($data['condition']);
        }

        if (array_key_exists('min_order', $data)) {
            $attributes['min_order'] = $this->intAtLeast($data['min_order'], 1, 'Minimal order');
        }

        if (array_key_exists('weight_gram', $data)) {
            $attributes['weight_gram'] = $this->intAtLeast($data['weight_gram'], 1, 'Berat produk');
        }

        if ($attributes !== []) {
            $product->update($attributes);
        }

        return $this->loadProduct($product);
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     */
    public function syncVariants(Product $product, array $variants): void
    {
        $items = array_values($variants);
        if ($items === []) {
            throw new DomainException('Produk minimal harus memiliki satu varian.');
        }

        $existing = $product->variants()->get()->keyBy('id');
        $keptIds = [];
        $seenIds = [];

        foreach ($items as $index => $variant) {
            if (! is_array($variant)) {
                throw new DomainException('Data varian tidak valid.');
            }

            $id = null;
            if (isset($variant['id']) && $variant['id'] !== '') {
                $id = $this->intAtLeast($variant['id'], 1, 'ID varian');
                if (! $existing->has($id)) {
                    throw new DomainException('Varian bukan milik produk ini.');
                }
                if (isset($seenIds[$id])) {
                    throw new DomainException('Varian duplikat dalam data.');
                }
                $seenIds[$id] = true;
                $keptIds[] = $id;
            }

            $items[$index]['_id'] = $id;
        }

        $reservedSkus = [];
        $normalized = [];
        $defaultAssigned = false;

        foreach ($items as $index => $variant) {
            $id = $variant['_id'];
            $skuInput = isset($variant['sku']) && is_string($variant['sku']) ? trim($variant['sku']) : '';

            if ($skuInput === '') {
                $sku = $id !== null
                    ? (string) $existing->get($id)->sku
                    : $this->generateSku($product->name, $reservedSkus);
            } else {
                if (mb_strlen($skuInput) > 100) {
                    throw new DomainException('SKU maksimal 100 karakter.');
                }
                if (in_array($skuInput, $reservedSkus, true)) {
                    throw new DomainException("SKU {$skuInput} duplikat.");
                }
                if (ProductVariant::where('sku', $skuInput)->where('product_id', '!=', $product->id)->exists()) {
                    throw new DomainException("SKU {$skuInput} sudah digunakan.");
                }
                $sku = $skuInput;
            }

            if (in_array($sku, $reservedSkus, true)) {
                throw new DomainException("SKU {$sku} duplikat.");
            }
            $reservedSkus[] = $sku;

            $price = $this->intAtLeast($variant['price'] ?? null, 0, 'Harga varian #'.($index + 1));
            $stock = $this->intAtLeast($variant['stock'] ?? 0, 0, 'Stok varian #'.($index + 1));
            $weight = $this->intAtLeast($variant['weight_gram'] ?? $product->weight_gram, 1, 'Berat varian #'.($index + 1));
            $options = $variant['options_json'] ?? $variant['options'] ?? null;
            if ($options !== null && ! is_array($options)) {
                throw new DomainException('Opsi varian harus berupa array.');
            }

            $isDefault = (bool) ($variant['is_default'] ?? false) && ! $defaultAssigned;
            if ($isDefault) {
                $defaultAssigned = true;
            }

            $normalized[] = [
                '_id' => $id,
                'sku' => $sku,
                'options_json' => $options,
                'price' => $price,
                'stock' => $stock,
                'weight_gram' => $weight,
                'is_default' => $isDefault,
            ];
        }

        if (! $defaultAssigned) {
            $normalized[0]['is_default'] = true;
        }

        DB::transaction(function () use ($product, $keptIds, $normalized, $existing) {
            $deleteQuery = $product->variants();
            if ($keptIds === []) {
                $deleteQuery->delete();
            } else {
                $deleteQuery->whereNotIn('id', $keptIds)->delete();
            }

            foreach ($normalized as $row) {
                $id = $row['_id'];
                unset($row['_id']);

                if ($id !== null) {
                    $existing->get($id)->update($row);
                } else {
                    $product->variants()->create($row);
                }
            }
        });
    }

    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @return Collection<int, ProductImage>
     */
    public function addImages(Product $product, array $uploadedFiles): Collection
    {
        $files = array_values($uploadedFiles);

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                throw new DomainException('File gambar produk tidak valid.');
            }
            UploadedFileValidator::assertImage($file, 'Gambar produk');
        }

        if ($files === []) {
            return new Collection;
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use ($product, $files, &$storedPaths) {
                $hasExisting = $product->images()->exists();
                $nextOrder = $hasExisting ? ((int) $product->images()->max('sort_order')) + 1 : 0;
                $created = new Collection;

                foreach ($files as $index => $file) {
                    $path = $file->store('products/'.$product->id, self::PUBLIC_DISK);
                    if ($path === false) {
                        throw new DomainException('Gambar produk gagal disimpan.');
                    }
                    $storedPaths[] = $path;

                    $created->push($product->images()->create([
                        'path' => $path,
                        'sort_order' => $nextOrder + $index,
                        'is_primary' => ! $hasExisting && $index === 0,
                    ]));
                }

                return $created;
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk(self::PUBLIC_DISK)->delete($path);
            }

            throw $e;
        }
    }

    /**
     * @param  array<int, int|string>  $orderedImageIds
     */
    public function reorderImages(Product $product, array $orderedImageIds): void
    {
        $ids = array_map(fn ($id) => $this->intAtLeast($id, 1, 'ID gambar'), $orderedImageIds);
        if (count($ids) !== count(array_unique($ids))) {
            throw new DomainException('ID gambar duplikat.');
        }

        $existingIds = $product->images()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($ids as $id) {
            if (! in_array($id, $existingIds, true)) {
                throw new DomainException('Gambar bukan milik produk ini.');
            }
        }

        $finalOrder = array_merge($ids, array_values(array_diff($existingIds, $ids)));

        DB::transaction(function () use ($product, $finalOrder) {
            foreach ($finalOrder as $order => $imageId) {
                ProductImage::whereKey($imageId)
                    ->where('product_id', $product->id)
                    ->update(['sort_order' => $order]);
            }
        });
    }

    public function setPrimaryImage(Product $product, ProductImage $image): void
    {
        $this->assertImageBelongsToProduct($product, $image);

        DB::transaction(function () use ($product, $image) {
            $product->images()->whereKeyNot($image->id)->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function deleteImage(Product $product, ProductImage $image): void
    {
        $this->assertImageBelongsToProduct($product, $image);
        $path = $image->path;

        DB::transaction(function () use ($product, $image) {
            $image->delete();

            if (! $product->images()->where('is_primary', true)->exists()) {
                $next = $product->images()->orderBy('sort_order')->orderBy('id')->first();
                $next?->update(['is_primary' => true]);
            }
        });

        Storage::disk(self::PUBLIC_DISK)->delete($path);
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function approveProduct(Product $product, Admin $admin): Product
    {
        return DB::transaction(function () use ($product, $admin) {
            $previous = $this->statusValue($product->status);

            $product->update(['status' => ProductStatus::Active]);
            $this->audit->log($admin, 'product.approved', $product, ['previous_status' => $previous]);

            return $this->loadProduct($product);
        });
    }

    public function banProduct(Product $product, Admin $admin, string $reason): Product
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('Alasan pemblokiran wajib diisi.');
        }

        return DB::transaction(function () use ($product, $admin, $reason) {
            $previous = $this->statusValue($product->status);

            $product->update(['status' => ProductStatus::Banned]);
            $this->audit->log($admin, 'product.banned', $product, [
                'previous_status' => $previous,
                'reason' => $reason,
            ]);

            return $this->loadProduct($product);
        });
    }

    public function unbanProduct(Product $product, Admin $admin): Product
    {
        if ($product->status !== ProductStatus::Banned) {
            throw new DomainException('Produk tidak sedang diblokir.');
        }

        return DB::transaction(function () use ($product, $admin) {
            $product->update(['status' => ProductStatus::Active]);
            $this->audit->log($admin, 'product.unbanned', $product, ['previous_status' => ProductStatus::Banned->value]);

            return $this->loadProduct($product);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     * @return array<int, array<string, mixed>>
     */
    private function normalizeNewVariants(string $productName, array $variants, int $defaultWeight): array
    {
        $reservedSkus = [];
        $normalized = [];
        $defaultAssigned = false;

        foreach (array_values($variants) as $index => $variant) {
            if (! is_array($variant)) {
                throw new DomainException('Data varian tidak valid.');
            }

            $skuInput = isset($variant['sku']) && is_string($variant['sku']) ? trim($variant['sku']) : '';
            if ($skuInput === '') {
                $sku = $this->generateSku($productName, $reservedSkus);
            } else {
                if (mb_strlen($skuInput) > 100) {
                    throw new DomainException('SKU maksimal 100 karakter.');
                }
                if (in_array($skuInput, $reservedSkus, true) || ProductVariant::where('sku', $skuInput)->exists()) {
                    throw new DomainException("SKU {$skuInput} sudah digunakan.");
                }
                $sku = $skuInput;
            }
            $reservedSkus[] = $sku;

            $price = $this->intAtLeast($variant['price'] ?? null, 0, 'Harga varian #'.($index + 1));
            $stock = $this->intAtLeast($variant['stock'] ?? 0, 0, 'Stok varian #'.($index + 1));
            $weight = $this->intAtLeast($variant['weight_gram'] ?? $defaultWeight, 1, 'Berat varian #'.($index + 1));
            $options = $variant['options_json'] ?? $variant['options'] ?? null;
            if ($options !== null && ! is_array($options)) {
                throw new DomainException('Opsi varian harus berupa array.');
            }

            $isDefault = (bool) ($variant['is_default'] ?? false) && ! $defaultAssigned;
            if ($isDefault) {
                $defaultAssigned = true;
            }

            $normalized[] = [
                'sku' => $sku,
                'options_json' => $options,
                'price' => $price,
                'stock' => $stock,
                'weight_gram' => $weight,
                'is_default' => $isDefault,
            ];
        }

        if (! $defaultAssigned) {
            $normalized[0]['is_default'] = true;
        }

        return $normalized;
    }

    /**
     * @param  array<int, string>  $reservedSkus
     */
    private function generateSku(string $base, array $reservedSkus): string
    {
        $prefix = Str::upper(Str::slug($base, '-')) ?: 'SKU';
        $candidate = $prefix.'-DEFAULT';
        $suffix = 2;

        while (in_array($candidate, $reservedSkus, true) || ProductVariant::where('sku', $candidate)->exists()) {
            $candidate = $prefix.'-'.$suffix++;
        }

        return $candidate;
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'produk';
        $candidate = $slug;
        $suffix = 2;

        while (Product::withTrashed()->where('slug', $candidate)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }

    private function requiredName(mixed $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            throw new DomainException('Nama produk wajib diisi.');
        }

        return $name;
    }

    private function categoryId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new DomainException('Kategori tidak valid.');
        }

        if (! Category::whereKey($id)->exists()) {
            throw new DomainException('Kategori tidak ditemukan.');
        }

        return $id;
    }

    private function normalizeCondition(mixed $value): ProductCondition
    {
        if ($value === null || $value === '') {
            return ProductCondition::New;
        }

        if ($value instanceof ProductCondition) {
            return $value;
        }

        $condition = ProductCondition::tryFrom((string) $value);
        if (! $condition) {
            throw new DomainException('Kondisi produk tidak valid.');
        }

        return $condition;
    }

    private function normalizeStatus(mixed $value): ProductStatus
    {
        if ($value instanceof ProductStatus) {
            return $value;
        }

        $status = ProductStatus::tryFrom((string) $value);
        if (! $status) {
            throw new DomainException('Status produk tidak valid.');
        }

        return $status;
    }

    private function intAtLeast(mixed $value, int $min, string $label): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
        if ($int === false) {
            throw new DomainException("{$label} harus berupa bilangan bulat minimal {$min}.");
        }

        return $int;
    }

    private function storeIsActive(Product $product): bool
    {
        return $product->store()->where('status', StoreStatus::Active->value)->exists();
    }

    private function assertImageBelongsToProduct(Product $product, ProductImage $image): void
    {
        if ((int) $image->product_id !== (int) $product->id) {
            throw new DomainException('Gambar bukan milik produk ini.');
        }
    }

    private function loadProduct(Product $product): Product
    {
        return $product->refresh()->load([
            'store',
            'category',
            'images' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
            'variants',
        ]);
    }

    private function statusValue(mixed $status): string
    {
        return $status instanceof ProductStatus ? $status->value : (string) $status;
    }
}
