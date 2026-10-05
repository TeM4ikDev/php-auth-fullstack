<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Service\ReserveStock;
use App\Domain\Entity;
use App\Domain\Exception\CrossStoreOrderException;
use App\Infrastructure\Messaging\OutboxWriter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryCatalogRepository;

final class ReserveStockTest extends TestCase
{
    private InMemoryCatalogRepository $repository;

    private ReserveStock $service;

    protected function setUp(): void
    {
        $this->repository = new InMemoryCatalogRepository();
        $this->service = new ReserveStock($this->repository, new OutboxWriter($this->repository));
    }

    #[Test]
    public function it_reserves_stock_when_enough_is_available(): void
    {
        $this->seedProduct(1, storeId: 1);
        $this->seedStock(productId: 1, storeId: 1, quantity: 10, reserved: 0);

        $this->service->handle('order-1', 1, [['productId' => 1, 'quantity' => 3]]);

        $stock = $this->repository->findOneBy(Entity::Stock, [['product_id', '=', 1]]);
        self::assertSame(3, $stock['reserved']);

        $reservation = $this->repository->findOneBy(Entity::StockReservation, [['order_id', '=', 'order-1']]);
        self::assertNotNull($reservation);
        self::assertSame('reserved', $reservation['status']);
        self::assertSame(3, $reservation['quantity']);

        $events = $this->repository->findBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.reserved']]);
        self::assertCount(1, $events);
    }

    #[Test]
    public function it_does_not_reserve_anything_when_stock_is_insufficient(): void
    {
        $this->seedProduct(1, storeId: 1);
        $this->seedStock(productId: 1, storeId: 1, quantity: 2, reserved: 0);

        $this->service->handle('order-1', 1, [['productId' => 1, 'quantity' => 5]]);

        $stock = $this->repository->findOneBy(Entity::Stock, [['product_id', '=', 1]]);
        self::assertSame(0, $stock['reserved']);

        self::assertNull($this->repository->findOneBy(Entity::StockReservation, [['order_id', '=', 'order-1']]));

        $failures = $this->repository->findBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.reservation_failed']]);
        self::assertCount(1, $failures);

        $payload = json_decode($failures[0]['payload'], true);
        self::assertSame('order-1', $payload['orderId']);
        self::assertSame([['productId' => 1, 'requested' => 5, 'available' => 2]], $payload['shortages']);
    }

    #[Test]
    public function it_rejects_an_order_mixing_products_from_different_stores(): void
    {
        $this->seedProduct(1, storeId: 1);
        $this->seedProduct(2, storeId: 2);
        $this->seedStock(productId: 1, storeId: 1, quantity: 10, reserved: 0);
        $this->seedStock(productId: 2, storeId: 2, quantity: 10, reserved: 0);

        $this->expectException(CrossStoreOrderException::class);

        $this->service->handle('order-1', 1, [
            ['productId' => 1, 'quantity' => 1],
            ['productId' => 2, 'quantity' => 1],
        ]);
    }

    #[Test]
    public function it_reserves_multiple_items_atomically(): void
    {
        $this->seedProduct(1, storeId: 1);
        $this->seedProduct(2, storeId: 1);
        $this->seedStock(productId: 1, storeId: 1, quantity: 10, reserved: 0);
        $this->seedStock(productId: 2, storeId: 1, quantity: 10, reserved: 0);

        $this->service->handle('order-1', 1, [
            ['productId' => 1, 'quantity' => 2],
            ['productId' => 2, 'quantity' => 4],
        ]);

        self::assertSame(2, $this->repository->findOneBy(Entity::Stock, [['product_id', '=', 1]])['reserved']);
        self::assertSame(4, $this->repository->findOneBy(Entity::Stock, [['product_id', '=', 2]])['reserved']);
    }

    private function seedProduct(int $id, int $storeId): void
    {
        $this->repository->insert(Entity::Product, [
            'id' => $id, 'store_id' => $storeId, 'category_id' => 1, 'sku' => "SKU{$id}", 'slug' => "slug-{$id}",
            'name' => "Product {$id}", 'description' => null, 'price_minor' => 1000, 'currency' => 'USD',
            'status' => 'active', 'deleted_at' => null,
        ]);
    }

    private function seedStock(int $productId, int $storeId, int $quantity, int $reserved): void
    {
        $this->repository->insert(Entity::Stock, [
            'product_id' => $productId, 'store_id' => $storeId, 'quantity' => $quantity, 'reserved' => $reserved,
        ]);
    }
}
