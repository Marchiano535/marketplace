<?php

namespace Tests\Feature\M1;

use App\Domain\Catalog\DTOs\ProductFilterDTO;
use App\Domain\Catalog\ProductService;
use App\Domain\Catalog\SearchService;
use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private const SEEDED_SLUGS = [
        'smartphone-x-5g',
        'power-bank-20000mah',
        'earphone-bluetooth-tws',
        'kaos-polos-premium',
        'jaket-denim-casual',
        'celana-chino-slim',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function search(array $input = []): LengthAwarePaginator
    {
        return app(SearchService::class)->search(ProductFilterDTO::fromArray($input));
    }

    private function slugs(LengthAwarePaginator $result): array
    {
        return collect($result->items())->pluck('slug')->all();
    }

    private function rawProduct(Store $store, string $name, ProductStatus $status, ?Category $category = null): Product
    {
        $product = Product::create([
            'store_id' => $store->id,
            'category_id' => $category?->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'description' => 'Produk uji '.$name,
            'condition' => ProductCondition::New,
            'status' => $status,
            'min_order' => 1,
            'weight_gram' => 200,
        ]);

        $product->variants()->create([
            'sku' => 'TEST-'.Str::upper(Str::random(10)),
            'price' => 50000,
            'stock' => 5,
            'weight_gram' => 200,
            'is_default' => true,
        ]);

        return $product;
    }

    private function extraStore(StoreStatus $status): Store
    {
        return Store::factory()->create([
            'user_id' => User::factory()->create()->id,
            'status' => $status,
        ]);
    }

    public function test_keyword_search_and_like_wildcard_escaping(): void
    {
        $this->assertSame(['smartphone-x-5g'], $this->slugs($this->search(['q' => 'smartphone'])));
        $this->assertSame(['power-bank-20000mah'], $this->slugs($this->search(['q' => 'POWER'])));

        $this->assertSame(0, $this->search(['q' => '%'])->total());
        $this->assertSame(0, $this->search(['q' => '_'])->total());
    }

    public function test_category_filter_includes_all_descendants(): void
    {
        $electronics = Category::where('slug', 'elektronik')->firstOrFail();
        $handphone = Category::where('slug', 'handphone-tablet')->firstOrFail();

        $parentResult = $this->search(['categorySlugOrId' => 'elektronik']);
        $this->assertSame(3, $parentResult->total());
        $this->assertEqualsCanonicalizing(
            ['smartphone-x-5g', 'power-bank-20000mah', 'earphone-bluetooth-tws'],
            $this->slugs($parentResult),
        );

        $this->assertSame(3, $this->search(['categorySlugOrId' => $handphone->id])->total());
        $this->assertSame(0, $this->search(['categorySlugOrId' => 'tidak-ada'])->total());

        $grandchild = Category::create([
            'parent_id' => $handphone->id,
            'name' => 'Aksesoris HP',
            'slug' => 'aksesoris-hp',
            'is_active' => true,
        ]);
        $store = Store::where('slug', 'toko-andi-elektronik')->firstOrFail();

        app(ProductService::class)->create($store, [
            'name' => 'Casing HP',
            'category_id' => $grandchild->id,
            'condition' => 'new',
            'status' => 'active',
            'min_order' => 1,
            'weight_gram' => 200,
            'price' => 50000,
            'stock' => 3,
        ]);

        $nestedResult = $this->search(['categorySlugOrId' => $electronics->id]);
        $this->assertSame(4, $nestedResult->total());
        $this->assertContains('casing-hp', $this->slugs($nestedResult));
    }

    public function test_price_range_and_stock_filter_use_variants(): void
    {
        $priced = $this->search(['minPrice' => 200000, 'maxPrice' => 300000]);
        $this->assertEqualsCanonicalizing(['power-bank-20000mah', 'jaket-denim-casual'], $this->slugs($priced));

        $powerBank = Product::where('slug', 'power-bank-20000mah')->firstOrFail();
        ProductVariant::where('product_id', $powerBank->id)->update(['stock' => 0]);

        $this->assertSame(5, $this->search(['inStock' => true])->total());
        $this->assertSame(6, $this->search(['inStock' => false])->total());
        $this->assertSame(
            ['jaket-denim-casual'],
            $this->slugs($this->search(['minPrice' => 200000, 'maxPrice' => 300000, 'inStock' => true])),
        );
    }

    public function test_city_condition_store_and_rating_filters(): void
    {
        $this->assertEqualsCanonicalizing(
            ['kaos-polos-premium', 'jaket-denim-casual', 'celana-chino-slim'],
            $this->slugs($this->search(['city' => 'Bandung'])),
        );
        $this->assertEqualsCanonicalizing(
            ['smartphone-x-5g', 'power-bank-20000mah', 'earphone-bluetooth-tws'],
            $this->slugs($this->search(['city' => 'Jakarta'])),
        );

        $andi = Store::where('slug', 'toko-andi-elektronik')->firstOrFail();
        $this->assertSame(3, $this->search(['storeSlugOrId' => 'toko-andi-elektronik'])->total());
        $this->assertSame(3, $this->search(['storeSlugOrId' => $andi->id])->total());
        $this->assertSame(0, $this->search(['storeSlugOrId' => 'toko-tidak-ada'])->total());

        $powerBank = Product::where('slug', 'power-bank-20000mah')->firstOrFail();
        $powerBank->update(['condition' => ProductCondition::Used]);
        $this->assertSame(['power-bank-20000mah'], $this->slugs($this->search(['condition' => 'used'])));
        $this->assertSame(5, $this->search(['condition' => 'new'])->total());

        Product::where('slug', 'smartphone-x-5g')->update(['rating_avg' => 4.8]);
        Product::where('slug', 'power-bank-20000mah')->update(['rating_avg' => 4.2]);
        $this->assertSame(['smartphone-x-5g'], $this->slugs($this->search(['minRating' => 4.5])));
        $this->assertEqualsCanonicalizing(
            ['smartphone-x-5g', 'power-bank-20000mah'],
            $this->slugs($this->search(['minRating' => 4])),
        );
    }

    public function test_sorting_modes(): void
    {
        $ages = [
            'smartphone-x-5g' => 10,
            'power-bank-20000mah' => 9,
            'earphone-bluetooth-tws' => 8,
            'kaos-polos-premium' => 3,
            'jaket-denim-casual' => 2,
            'celana-chino-slim' => 1,
        ];
        foreach ($ages as $slug => $days) {
            Product::where('slug', $slug)->update(['created_at' => now()->subDays($days)]);
        }

        $this->assertSame(
            ['celana-chino-slim', 'jaket-denim-casual', 'kaos-polos-premium', 'earphone-bluetooth-tws', 'power-bank-20000mah', 'smartphone-x-5g'],
            $this->slugs($this->search(['sort' => 'newest'])),
        );

        $priceAsc = [
            'kaos-polos-premium',
            'earphone-bluetooth-tws',
            'celana-chino-slim',
            'power-bank-20000mah',
            'jaket-denim-casual',
            'smartphone-x-5g',
        ];
        $this->assertSame($priceAsc, $this->slugs($this->search(['sort' => 'price_asc'])));
        $this->assertSame(array_reverse($priceAsc), $this->slugs($this->search(['sort' => 'price_desc'])));

        Product::where('slug', 'kaos-polos-premium')->update(['sold_count' => 10]);
        Product::where('slug', 'power-bank-20000mah')->update(['sold_count' => 5]);
        $this->assertSame(
            ['kaos-polos-premium', 'power-bank-20000mah'],
            array_slice($this->slugs($this->search(['sort' => 'best_selling'])), 0, 2),
        );

        Product::where('slug', 'kaos-polos-premium')->update(['sold_count' => 5, 'rating_avg' => 3.0]);
        Product::where('slug', 'power-bank-20000mah')->update(['sold_count' => 5, 'rating_avg' => 4.8]);
        $this->assertSame(
            ['power-bank-20000mah', 'kaos-polos-premium'],
            array_slice($this->slugs($this->search(['sort' => 'relevant'])), 0, 2),
        );
    }

    public function test_only_active_products_from_active_stores_are_public(): void
    {
        $activeStore = Store::where('slug', 'toko-andi-elektronik')->firstOrFail();
        $category = Category::where('slug', 'handphone-tablet')->firstOrFail();

        $draft = $this->rawProduct($activeStore, 'Draft Tersembunyi', ProductStatus::Draft, $category);
        $inactive = $this->rawProduct($activeStore, 'Nonaktif Tersembunyi', ProductStatus::Inactive, $category);
        $banned = $this->rawProduct($activeStore, 'Banned Tersembunyi', ProductStatus::Banned, $category);
        $deleted = $this->rawProduct($activeStore, 'Terhapus Tersembunyi', ProductStatus::Active, $category);
        $deleted->delete();

        $pendingProduct = $this->rawProduct($this->extraStore(StoreStatus::PendingReview), 'Pending Store Product', ProductStatus::Active);
        $rejectedProduct = $this->rawProduct($this->extraStore(StoreStatus::Rejected), 'Rejected Store Product', ProductStatus::Active);
        $suspendedProduct = $this->rawProduct($this->extraStore(StoreStatus::Suspended), 'Suspended Store Product', ProductStatus::Active);
        $holidayProduct = $this->rawProduct($this->extraStore(StoreStatus::Holiday), 'Holiday Store Product', ProductStatus::Active);

        $result = $this->search(['perPage' => 48]);
        $this->assertSame(6, $result->total());
        $this->assertEqualsCanonicalizing(self::SEEDED_SLUGS, $this->slugs($result));

        foreach ($result->items() as $product) {
            $this->assertTrue($product->relationLoaded('store'));
            $this->assertTrue($product->relationLoaded('category'));
            $this->assertTrue($product->relationLoaded('images'));
            $this->assertTrue($product->relationLoaded('variants'));
            $this->assertNotNull($product->store->slug);
            $this->assertNotNull($product->category->slug);
            $this->assertNotEmpty($product->variants);
            $product->store->name;
            $product->category->name;
            $product->images->count();
            $product->variants->first()->price;
        }

        $search = app(SearchService::class);
        $public = $search->findPublicProductBySlug('smartphone-x-5g');
        $this->assertNotNull($public);
        $this->assertSame('toko-andi-elektronik', $public->store->slug);
        $this->assertSame('handphone-tablet', $public->category->slug);
        $this->assertCount(2, $public->variants);

        $this->assertNull($search->findPublicProductBySlug('tidak-ada'));
        $this->assertNull($search->findPublicProductBySlug($draft->slug));
        $this->assertNull($search->findPublicProductBySlug($inactive->slug));
        $this->assertNull($search->findPublicProductBySlug($banned->slug));
        $this->assertNull($search->findPublicProductBySlug($deleted->slug));
        $this->assertNull($search->findPublicProductBySlug($pendingProduct->slug));
        $this->assertNull($search->findPublicProductBySlug($rejectedProduct->slug));
        $this->assertNull($search->findPublicProductBySlug($suspendedProduct->slug));
        $this->assertNull($search->findPublicProductBySlug($holidayProduct->slug));

        $publicStore = $search->findPublicStoreBySlug('toko-andi-elektronik');
        $this->assertNotNull($publicStore);
        $this->assertCount(3, $publicStore->products);
        $this->assertTrue($publicStore->relationLoaded('categories'));
        $this->assertContains('handphone-tablet', $publicStore->categories->pluck('slug')->all());
        foreach ($publicStore->products as $product) {
            $product->category->name;
            $product->variants->first()->price;
            $product->images->count();
        }

        $this->assertNull($search->findPublicStoreBySlug('toko-tidak-ada'));

        $siti = Store::where('slug', 'toko-siti-fashion')->firstOrFail();
        $siti->update(['status' => StoreStatus::Holiday]);
        $this->assertNull($search->findPublicStoreBySlug('toko-siti-fashion'));

        $siti->update(['status' => StoreStatus::Suspended]);
        $this->assertNull($search->findPublicStoreBySlug('toko-siti-fashion'));
    }

    public function test_filter_dto_normalizes_input_and_clamps_per_page(): void
    {
        $dto = ProductFilterDTO::fromArray([
            'q' => '  kaos  ',
            'category' => 'fashion',
            'store' => 1,
            'city' => ' Bandung ',
            'min_price' => '1000',
            'max_price' => 5000,
            'min_rating' => 9,
            'in_stock' => 'true',
            'condition' => 'used',
            'sort' => 'invalid',
            'perPage' => 100,
        ]);

        $this->assertSame('kaos', $dto->q);
        $this->assertSame('fashion', $dto->categorySlugOrId);
        $this->assertSame(1, $dto->storeSlugOrId);
        $this->assertSame('Bandung', $dto->city);
        $this->assertSame(1000, $dto->minPrice);
        $this->assertSame(5000, $dto->maxPrice);
        $this->assertSame(5.0, $dto->minRating);
        $this->assertTrue($dto->inStock);
        $this->assertSame(ProductCondition::Used, $dto->condition);
        $this->assertSame('relevant', $dto->sort);
        $this->assertSame(48, $dto->perPage);

        $this->assertSame(1, ProductFilterDTO::fromArray(['perPage' => 0])->perPage);
    }
}
