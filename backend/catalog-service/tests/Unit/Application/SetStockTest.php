<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Service\SetStock;
use App\Domain\Entity;
use App\Domain\Exception\ProductNotFoundException;
use App\Infrastructure\Messaging\OutboxWriter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryCatalogRepository;

final class SetStockTest extends TestCase
{
    private InMemoryCatalogRepository $repository;

    private SetStock $service;

    protected function setUp(): void
    {
        $this->repository = new InMemoryCatalogRepository();
        $this->service = new SetStock($this->repository, new OutboxWriter($this->repository));

        $this->repository->insert(Entity::Product, [
            'id' => 1, 'store_id' => 1, 'category_id' => 1, 'sku' => 'SKU1', 'slug' => 'slug-1',
            'name' => 'Product 1', 'description' => null, 'price_minor' => 1000, 'currency' => 'USD',
            'status' => 'active', 'deleted_at' => null,
        ]);
    }

    #[Test]
    public function it_creates_a_stock_row_when_none_exists(): void
    {
        $dto = $this->service->handle(1, 1, 20);

        self::assertSame(20, $dto->quantity);
        self::assertSame(0, $dto->reserved);
        self::assertNotNull($this->repository->findOneBy(Entity::Stock, [['product_id', '=', 1]]));
    }

    #[Test]
    public function it_overwrites_quantity_without_touching_reserved(): void
    {
        $this->repository->insert(Entity::Stock, ['product_id' => 1, 'store_id' => 1, 'quantity' => 10, 'reserved' => 4]);

        $dto = $this->service->handle(1, 1, 50);

        self::assertSame(50, $dto->quantity);
        self::assertSame(4, $dto->reserved);
    }

    #[Test]
    public function it_rejects_an_unknown_product(): void
    {
        $this->expectException(ProductNotFoundException::class);

        $this->service->handle(1, 999, 10);
    }
}
