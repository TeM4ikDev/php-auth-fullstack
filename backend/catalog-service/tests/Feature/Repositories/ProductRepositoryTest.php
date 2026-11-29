<?php

declare(strict_types=1);

namespace Tests\Feature\Repositories;

use App\Dto\Product\ProductFiltersDto;
use App\Models\Category;
use App\Models\CategoryClosure;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Store;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\RealDatabaseTestCase;

final class ProductRepositoryTest extends RealDatabaseTestCase
{
    private ProductRepositoryInterface $repository;

    private int $storeId;

    private int $categoryId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = $this->app->make(ProductRepositoryInterface::class);
        $this->storeId = Store::create(['name' => 'Store', 'slug' => 'store-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
        $this->categoryId = Category::create(['store_id' => $this->storeId, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'position' => 0])->id;
    }

    #[Test]
    public function it_filters_by_price_range(): void
    {
        $this->seedProduct(priceMinor: 500);
        $this->seedProduct(priceMinor: 1500);
        $this->seedProduct(priceMinor: 2500);

        $result = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, minPriceMinor: 1000, maxPriceMinor: 2000));

        self::assertSame(1, $result->total);
    }

    #[Test]
    public function it_excludes_soft_deleted_and_other_store_products(): void
    {
        $this->seedProduct(priceMinor: 500);
        $deleted = $this->seedProduct(priceMinor: 500);
        $deleted->delete();

        $otherStoreId = Store::create(['name' => 'Other', 'slug' => 'store-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active'])->id;
        $otherCategoryId = Category::create(['store_id' => $otherStoreId, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'position' => 0])->id;
        $this->seedProduct(priceMinor: 500, storeId: $otherStoreId, categoryId: $otherCategoryId);

        $result = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId));

        self::assertSame(1, $result->total);
    }

    #[Test]
    public function public_listing_only_sees_active_products_when_status_filter_is_set(): void
    {
        $this->seedProduct(priceMinor: 500, status: 'active');
        $this->seedProduct(priceMinor: 500, status: 'draft');

        $result = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, status: 'active'));

        self::assertSame(1, $result->total);
    }

    #[Test]
    public function admin_listing_sees_every_status_when_no_status_filter_is_given(): void
    {
        $this->seedProduct(priceMinor: 500, status: 'active');
        $this->seedProduct(priceMinor: 500, status: 'draft');

        $result = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId));

        self::assertSame(2, $result->total);
    }

    #[Test]
    public function it_filters_by_category_subtree_via_closure_table(): void
    {
        $child = Category::create(['store_id' => $this->storeId, 'parent_id' => $this->categoryId, 'name' => 'Child', 'slug' => 'child-' . bin2hex(random_bytes(4)), 'position' => 0]);
        CategoryClosure::query()->insert([
            ['ancestor_id' => $this->categoryId, 'descendant_id' => $this->categoryId, 'depth' => 0],
            ['ancestor_id' => $this->categoryId, 'descendant_id' => $child->id, 'depth' => 1],
            ['ancestor_id' => $child->id, 'descendant_id' => $child->id, 'depth' => 0],
        ]);

        $inSubtree = $this->seedProduct(priceMinor: 500, categoryId: $child->id);
        $this->seedProduct(priceMinor: 500); // не в поддереве $this->categoryId... на самом деле тоже в нём

        $result = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, categoryIds: [$this->categoryId]));

        // Оба товара лежат внутри поддерева корневой категории (сама категория — её предок с depth=0).
        self::assertSame(2, $result->total);

        $onlyChild = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, categoryIds: [$child->id]));
        self::assertSame(1, $onlyChild->total);
        self::assertSame($inSubtree->id, $onlyChild->items[0]->id);
    }

    #[Test]
    public function it_filters_by_stock_availability(): void
    {
        $a = $this->seedProduct(priceMinor: 500);
        $b = $this->seedProduct(priceMinor: 500);
        Stock::query()->where('product_id', $a->id)->update(['quantity' => 5, 'reserved' => 0]);
        Stock::query()->where('product_id', $b->id)->update(['quantity' => 5, 'reserved' => 5]);

        $inStock = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, inStock: true));
        $outOfStock = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, inStock: false));

        self::assertSame([$a->id], array_map(static fn ($item): int => $item->id, $inStock->items));
        self::assertSame([$b->id], array_map(static fn ($item): int => $item->id, $outOfStock->items));
    }

    #[Test]
    public function it_paginates_results(): void
    {
        $this->seedProduct(priceMinor: 500);
        $this->seedProduct(priceMinor: 500);
        $this->seedProduct(priceMinor: 500);

        $page1 = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, perPage: 2, page: 1));
        $page2 = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, perPage: 2, page: 2));

        self::assertSame(3, $page1->total);
        self::assertCount(2, $page1->items);
        self::assertCount(1, $page2->items);
    }

    #[Test]
    public function it_returns_products_of_any_selected_category(): void
    {
        $first = $this->createRootCategory();
        $second = $this->createRootCategory();
        $other = $this->createRootCategory();

        $this->seedProduct(priceMinor: 500, categoryId: $first);
        $this->seedProduct(priceMinor: 500, categoryId: $second);
        $this->seedProduct(priceMinor: 500, categoryId: $other);

        $result = $this->repository->getList(new ProductFiltersDto(storeId: $this->storeId, categoryIds: [$first, $second]));

        self::assertSame(2, $result->total);
    }

    private function createRootCategory(): int
    {
        $id = Category::create(['store_id' => $this->storeId, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'position' => 0])->id;
        CategoryClosure::query()->insert(['ancestor_id' => $id, 'descendant_id' => $id, 'depth' => 0]);

        return $id;
    }

    private function seedProduct(int $priceMinor, ?int $storeId = null, ?int $categoryId = null, string $status = 'active'): Product
    {
        $product = Product::create([
            'store_id' => $storeId ?? $this->storeId,
            'category_id' => $categoryId ?? $this->categoryId,
            'sku' => 'SKU-' . bin2hex(random_bytes(4)),
            'slug' => 'slug-' . bin2hex(random_bytes(4)),
            'name' => 'Product',
            'price_minor' => $priceMinor,
            'currency' => 'USD',
            'status' => $status,
        ]);

        Stock::create(['product_id' => $product->id, 'store_id' => $storeId ?? $this->storeId, 'quantity' => 0, 'reserved' => 0]);

        return $product;
    }
}
