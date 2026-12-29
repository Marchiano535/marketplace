<?php

namespace App\Domain\Catalog\DTOs;

use App\Enums\ProductCondition;

readonly class ProductFilterDTO
{
    public const SORTS = ['relevant', 'newest', 'price_asc', 'price_desc', 'best_selling'];

    public function __construct(
        public string $q = '',
        public int|string|null $categorySlugOrId = null,
        public int|string|null $storeSlugOrId = null,
        public ?string $city = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?float $minRating = null,
        public bool $inStock = false,
        public ProductCondition|string|null $condition = null,
        public string $sort = 'relevant',
        public int $perPage = 12,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $sort = isset($input['sort']) && in_array($input['sort'], self::SORTS, true)
            ? (string) $input['sort']
            : 'relevant';

        $condition = null;
        if (isset($input['condition']) && $input['condition'] !== '') {
            $condition = $input['condition'] instanceof ProductCondition
                ? $input['condition']
                : ProductCondition::tryFrom((string) $input['condition']);
        }

        $perPage = filter_var($input['perPage'] ?? 12, FILTER_VALIDATE_INT);
        $perPage = $perPage === false ? 12 : max(1, min(48, $perPage));

        return new self(
            q: trim((string) ($input['q'] ?? '')),
            categorySlugOrId: self::nullableStringOrInt($input['categorySlugOrId'] ?? $input['category'] ?? null),
            storeSlugOrId: self::nullableStringOrInt($input['storeSlugOrId'] ?? $input['store'] ?? null),
            city: self::nullableString($input['city'] ?? null),
            minPrice: self::nullableInt($input['minPrice'] ?? $input['min_price'] ?? null),
            maxPrice: self::nullableInt($input['maxPrice'] ?? $input['max_price'] ?? null),
            minRating: self::nullableFloat($input['minRating'] ?? $input['min_rating'] ?? null),
            inStock: filter_var($input['inStock'] ?? $input['in_stock'] ?? false, FILTER_VALIDATE_BOOLEAN),
            condition: $condition,
            sort: $sort,
            perPage: $perPage,
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function nullableStringOrInt(mixed $value): int|string|null
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        return $int === false ? null : $int;
    }

    private static function nullableFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        $float = (float) $value;

        return max(0.0, min(5.0, $float));
    }
}
