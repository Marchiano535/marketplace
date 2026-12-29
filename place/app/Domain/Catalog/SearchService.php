<?php

namespace App\Domain\Catalog;

use App\Domain\Catalog\DTOs\ProductFilterDTO;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SearchService
{
    /**
     * Pencarian publik hanya menampilkan produk active dari toko active.
     * Toko berstatus holiday/pending_review/rejected/suspended tidak ditampilkan.
     */
    public function search(ProductFilterDTO $filter): LengthAwarePaginator
    {
        $perPage = max(1, min(48, $filter->perPage));

        $query = Product::query()
            ->where('status', ProductStatus::Active->value)
            ->whereHas('store', fn (Builder $store) => $store->where('status', StoreStatus::Active->value));

        $keyword = trim($filter->q);
        if ($keyword !== '') {
            $this->applyKeyword($query, $keyword);
        }

        if ($filter->categorySlugOrId !== null && $filter->categorySlugOrId !== '') {
            $categoryIds = $this->categoryIds($filter->categorySlugOrId);
            if ($categoryIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('category_id', $categoryIds);
            }
        }

        if ($filter->storeSlugOrId !== null && $filter->storeSlugOrId !== '') {
            $storeId = $this->storeId($filter->storeSlugOrId);
            if ($storeId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('store_id', $storeId);
            }
        }

        if ($filter->city !== null) {
            $city = mb_strtolower(trim($filter->city));
            $query->whereHas('store', fn (Builder $store) => $store->whereRaw('LOWER(city) = ?', [$city]));
        }

        if ($filter->minPrice !== null || $filter->maxPrice !== null || $filter->inStock) {
            $query->whereHas('variants', function (Builder $variant) use ($filter) {
                if ($filter->minPrice !== null) {
                    $variant->where('price', '>=', $filter->minPrice);
                }
                if ($filter->maxPrice !== null) {
                    $variant->where('price', '<=', $filter->maxPrice);
                }
                if ($filter->inStock) {
                    $variant->where('stock', '>', 0);
                }
            });
        }

        if ($filter->minRating !== null) {
            $query->where('rating_avg', '>=', $filter->minRating);
        }

        $condition = $filter->condition;
        if ($condition instanceof ProductCondition || (is_string($condition) && $condition !== '')) {
            $value = $condition instanceof ProductCondition
                ? $condition->value
                : ProductCondition::tryFrom($condition)?->value;

            if ($value !== null) {
                $query->where('condition', $value);
            }
        }

        $this->applySort($query, $filter->sort);

        return $query
            ->with([
                'store',
                'category',
                'images' => fn ($images) => $images->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
                'variants',
            ])
            ->paginate($perPage);
    }

    public function findPublicProductBySlug(string $slug): ?Product
    {
        return Product::query()
            ->where('slug', $slug)
            ->where('status', ProductStatus::Active->value)
            ->whereHas('store', fn (Builder $store) => $store->where('status', StoreStatus::Active->value))
            ->with([
                'store',
                'category',
                'images' => fn ($images) => $images->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
                'variants',
            ])
            ->first();
    }

    public function findPublicStoreBySlug(string $slug): ?Store
    {
        $store = Store::query()
            ->where('slug', $slug)
            ->where('status', StoreStatus::Active->value)
            ->with([
                'products' => fn ($products) => $products
                    ->where('status', ProductStatus::Active->value)
                    ->with([
                        'category',
                        'images' => fn ($images) => $images->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id'),
                        'variants',
                    ])
                    ->latest()
                    ->orderByDesc('id'),
            ])
            ->first();

        if (! $store) {
            return null;
        }

        $categoryIds = $store->products
            ->pluck('category_id')
            ->filter()
            ->unique()
            ->values();

        $categories = $categoryIds->isEmpty()
            ? new Collection
            : Category::query()->whereIn('id', $categoryIds)->orderBy('name')->get();

        $store->setRelation('categories', $categories);

        return $store;
    }

    private function applyKeyword(Builder $query, string $keyword): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'pgsql'], true)) {
            $query->whereFullText(['name', 'description'], $keyword);

            return;
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
        $pattern = '%'.$escaped.'%';

        $query->where(function (Builder $nested) use ($pattern) {
            $nested->whereRaw("name LIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("description LIKE ? ESCAPE '\\'", [$pattern]);
        });
    }

    private function applySort(Builder $query, string $sort): void
    {
        switch ($sort) {
            case 'newest':
                $query->orderByDesc('created_at')->orderByDesc('id');
                break;

            case 'price_asc':
                $query->orderBy($this->minPriceSubquery())->orderByDesc('id');
                break;

            case 'price_desc':
                $query->orderByDesc($this->minPriceSubquery())->orderByDesc('id');
                break;

            case 'best_selling':
                $query->orderByDesc('sold_count')->orderByDesc('id');
                break;

            default:
                $query->orderByDesc('sold_count')->orderByDesc('rating_avg')->orderByDesc('id');
                break;
        }
    }

    private function minPriceSubquery(): Builder
    {
        return ProductVariant::query()
            ->selectRaw('MIN(price)')
            ->whereColumn('product_id', 'products.id');
    }

    /**
     * @return array<int, int>
     */
    private function categoryIds(int|string $value): array
    {
        if (ctype_digit((string) $value)) {
            $category = Category::find((int) $value);
        } else {
            $category = Category::where('slug', (string) $value)->first();
        }

        if (! $category) {
            return [];
        }

        $all = Category::query()->get(['id', 'parent_id']);
        $children = [];
        foreach ($all as $item) {
            $children[$item->parent_id ?? 0][] = $item->id;
        }

        $ids = [];
        $stack = [$category->id];

        while ($stack !== []) {
            $id = array_pop($stack);
            if (isset($ids[$id])) {
                continue;
            }
            $ids[$id] = $id;

            foreach ($children[$id] ?? [] as $childId) {
                $stack[] = $childId;
            }
        }

        return array_values($ids);
    }

    private function storeId(int|string $value): ?int
    {
        if (ctype_digit((string) $value)) {
            $id = Store::whereKey((int) $value)->value('id');
            if ($id !== null) {
                return (int) $id;
            }
        }

        $id = Store::where('slug', (string) $value)->value('id');

        return $id !== null ? (int) $id : null;
    }
}
