<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Dto\ProductFilter;
use App\Application\Service\HydrateProductDto;
use App\Application\Service\ListProducts;
use App\Domain\Entity;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryCatalogRepository;

final class ListProductsTest extends TestCase
{
    private InMemoryCatalogRepository $repository;

    private ListProducts $service;

    protected function setUp(): void
    {
        $this->repository = new InMemoryCatalogRepository();
        $this->service = new ListProducts($this->repository, new HydrateProductDto($this->repository));
    }

    #[Test]
    public function it_filters_by_price_range(): void
    {
        $this->seedProduct(1, priceMinor: 500);
        $this->seedProduct(2, priceMinor: 1500);
        $this->seedProduct(3, priceMinor: 2500);

        $result = $this->service->handle(new ProductFilter(storeId: 1, minPriceMinor: 1000, maxPriceMinor: 2000));

        self::assertSame(1, $result->total);
        self::assertSame(2, $result->items[0]->id);
    }

    #[Test]
    public function it_excludes_soft_deleted_and_other_store_products(): void
    {
        $this->seedProduct(1, priceMinor: 500);
        $this->seedProduct(2, priceMinor: 500, deleted: true);
        $this->seedProduct(3, priceMinor: 500, storeId: 2);

        $result = $this->service->handle(new ProductFilter(storeId: 1));

        self::assertSame(1, $result->total);
    }

    #[Test]
    public function public_listing_only_sees_active_products_when_status_filter_is_set(): void
    {
        $this->seedProduct(1, priceMinor: 500, status: 'active');
        $this->seedProduct(2, priceMinor: 500, status: 'draft');

        $result = $this->service->handle(new ProductFilter(storeId: 1, status: 'active'));

        self::assertSame(1, $result->total);
    }

    #[Test]
    public function admin_listing_sees_every_status_when_no_status_filter_is_given(): void
    {
        $this->seedProduct(1, priceMinor: 500, status: 'active');
        $this->seedProduct(2, priceMinor: 500, status: 'draft');

        $result = $this->service->handle(new ProductFilter(storeId: 1));

        self::assertSame(2, $result->total);
    }

    #[Test]
    public function it_filters_by_category_subtree_via_closure_table(): void
    {
        $this->repository->insert(Entity::CategoryClosure, ['ancestor_id' => 10, 'descendant_id' => 10, 'depth' => 0]);
        $this->repository->insert(Entity::CategoryClosure, ['ancestor_id' => 10, 'descendant_id' => 11, 'depth' => 1]);

        $this->seedProduct(1, priceMinor: 500, categoryId: 11); // ребёнок категории 10
        $this->seedProduct(2, priceMinor: 500, categoryId: 99); // не в поддереве

        $result = $this->service->handle(new ProductFilter(storeId: 1, categoryId: 10));

        self::assertSame(1, $result->total);
        self::assertSame(1, $result->items[0]->id);
    }

    #[Test]
    public function it_filters_by_stock_availability(): void
    {
        $this->seedProduct(1, priceMinor: 500);
        $this->seedProduct(2, priceMinor: 500);
        $this->repository->insert(Entity::Stock, ['product_id' => 1, 'store_id' => 1, 'quantity' => 5, 'reserved' => 0]);
        $this->repository->insert(Entity::Stock, ['product_id' => 2, 'store_id' => 1, 'quantity' => 5, 'reserved' => 5]);

        $inStock = $this->service->handle(new ProductFilter(storeId: 1, inStock: true));
        $outOfStock = $this->service->handle(new ProductFilter(storeId: 1, inStock: false));

        self::assertSame([1], array_column($inStock->items, 'id'));
        self::assertSame([2], array_column($outOfStock->items, 'id'));
    }

    #[Test]
    public function it_paginates_results(): void
    {
        $this->seedProduct(1, priceMinor: 500);
        $this->seedProduct(2, priceMinor: 500);
        $this->seedProduct(3, priceMinor: 500);

        $page1 = $this->service->handle(new ProductFilter(storeId: 1, perPage: 2, page: 1));
        $page2 = $this->service->handle(new ProductFilter(storeId: 1, perPage: 2, page: 2));

        self::assertSame(3, $page1->total);
        self::assertCount(2, $page1->items);
        self::assertCount(1, $page2->items);
    }

    private function seedProduct(
        int $id,
        int $priceMinor,
        int $storeId = 1,
        int $categoryId = 1,
        string $status = 'active',
        bool $deleted = false,
    ): void {
        $this->repository->insert(Entity::Product, [
            'id' => $id, 'store_id' => $storeId, 'category_id' => $categoryId, 'sku' => "SKU{$id}",
            'slug' => "slug-{$id}", 'name' => "Product {$id}", 'description' => null,
            'price_minor' => $priceMinor, 'currency' => 'USD', 'status' => $status,
            'deleted_at' => $deleted ? '2026-01-01 00:00:00' : null,
        ]);
    }
}
