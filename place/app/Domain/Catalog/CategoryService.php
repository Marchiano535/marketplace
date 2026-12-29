<?php

namespace App\Domain\Catalog;

use App\Domain\Platform\AuditLogService;
use App\Exceptions\DomainException;
use App\Models\Admin;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public const TREE_CACHE_KEY = 'categories.active_tree';

    public function __construct(private readonly AuditLogService $audit) {}

    public function getActiveTree(): Collection
    {
        return Cache::remember(self::TREE_CACHE_KEY, now()->addHour(), function () {
            $categories = Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $byParent = $categories->groupBy(fn (Category $category) => $category->parent_id ?? 0);

            $build = function (int $parentId) use (&$build, $byParent): Collection {
                return $byParent->get($parentId, new Collection)
                    ->map(function (Category $category) use (&$build) {
                        $category->setRelation('children', $build($category->id));

                        return $category;
                    })
                    ->values();
            };

            return $build(0);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Admin $admin, array $data): Category
    {
        $name = $this->requiredName($data['name'] ?? null);
        $parentId = $this->parentId($data['parent_id'] ?? null);

        if ($parentId !== null && ! Category::whereKey($parentId)->exists()) {
            throw new DomainException('Kategori induk tidak ditemukan.');
        }

        $category = Category::create([
            'parent_id' => $parentId,
            'name' => $name,
            'slug' => $this->uniqueSlug($data['slug'] ?? $name),
            'icon' => $data['icon'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => $this->nonNegativeInt($data['sort_order'] ?? 0, 'Urutan'),
            'commission_rate' => $this->commissionRate($data['commission_rate'] ?? null),
        ]);

        $this->invalidateTree();
        $this->audit->log($admin, 'category.created', $category, ['name' => $category->name, 'slug' => $category->slug]);

        return $category->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Admin $admin, Category $category, array $data): Category
    {
        $attributes = [];

        if (array_key_exists('name', $data)) {
            $attributes['name'] = $this->requiredName($data['name']);
        }

        if (array_key_exists('slug', $data)) {
            $attributes['slug'] = $this->uniqueSlug((string) $data['slug'], $category->id);
        } elseif (array_key_exists('name', $data) && $attributes['name'] !== $category->name) {
            $attributes['slug'] = $this->uniqueSlug($attributes['name'], $category->id);
        }

        if (array_key_exists('parent_id', $data)) {
            $parentId = $this->parentId($data['parent_id']);
            if ($parentId !== null) {
                if (! Category::whereKey($parentId)->exists()) {
                    throw new DomainException('Kategori induk tidak ditemukan.');
                }
                $this->assertNotCircular($category, $parentId);
            }
            $attributes['parent_id'] = $parentId;
        }

        if (array_key_exists('icon', $data)) {
            $attributes['icon'] = $data['icon'];
        }

        if (array_key_exists('is_active', $data)) {
            $attributes['is_active'] = (bool) $data['is_active'];
        }

        if (array_key_exists('sort_order', $data)) {
            $attributes['sort_order'] = $this->nonNegativeInt($data['sort_order'], 'Urutan');
        }

        if (array_key_exists('commission_rate', $data)) {
            $attributes['commission_rate'] = $this->commissionRate($data['commission_rate']);
        }

        if ($attributes !== []) {
            $category->update($attributes);
        }

        $this->invalidateTree();
        $this->audit->log($admin, 'category.updated', $category, ['fields' => array_keys($attributes)]);

        return $category->refresh();
    }

    public function delete(Admin $admin, Category $category): void
    {
        DB::transaction(function () use ($admin, $category) {
            $meta = ['name' => $category->name, 'slug' => $category->slug];
            $category->delete();
            $this->audit->log($admin, 'category.deleted', $category, $meta);
        });

        $this->invalidateTree();
    }

    private function assertNotCircular(Category $category, int $parentId): void
    {
        if ($parentId === $category->id) {
            throw new DomainException('Kategori tidak dapat menjadi induk dirinya sendiri.');
        }

        $seen = [];
        $cursor = Category::find($parentId);

        while ($cursor !== null) {
            if ($cursor->id === $category->id) {
                throw new DomainException('Kategori induk tidak boleh merupakan turunan dari kategori ini.');
            }

            if (isset($seen[$cursor->id])) {
                throw new DomainException('Struktur kategori tidak valid.');
            }
            $seen[$cursor->id] = true;

            $cursor = $cursor->parent_id !== null ? Category::find($cursor->parent_id) : null;
        }
    }

    private function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $slug = Str::slug($base) ?: 'kategori';
        $candidate = $slug;
        $suffix = 2;

        while (Category::where('slug', $candidate)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }

    private function requiredName(mixed $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            throw new DomainException('Nama kategori wajib diisi.');
        }

        return $name;
    }

    private function parentId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new DomainException('Kategori induk tidak valid.');
        }

        return $id;
    }

    private function nonNegativeInt(mixed $value, string $label): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($int === false) {
            throw new DomainException("{$label} harus berupa bilangan bulat non-negatif.");
        }

        return $int;
    }

    private function commissionRate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            throw new DomainException('Komisi harus berupa angka 0 sampai 100.');
        }

        $rate = (float) $value;
        if ($rate < 0 || $rate > 100) {
            throw new DomainException('Komisi harus berupa angka 0 sampai 100.');
        }

        return number_format($rate, 2, '.', '');
    }

    private function invalidateTree(): void
    {
        Cache::forget(self::TREE_CACHE_KEY);
    }
}
