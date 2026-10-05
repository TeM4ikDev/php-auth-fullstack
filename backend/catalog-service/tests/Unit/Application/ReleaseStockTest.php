<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Service\ReleaseStock;
use App\Domain\Entity;
use App\Infrastructure\Messaging\OutboxWriter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryCatalogRepository;

final class ReleaseStockTest extends TestCase
{
    private InMemoryCatalogRepository $repository;

    private ReleaseStock $service;

    protected function setUp(): void
    {
        $this->repository = new InMemoryCatalogRepository();
        $this->service = new ReleaseStock($this->repository, new OutboxWriter($this->repository));

        $this->repository->insert(Entity::Stock, ['product_id' => 1, 'store_id' => 1, 'quantity' => 10, 'reserved' => 3]);
        $this->repository->insert(Entity::StockReservation, [
            'order_id' => 'order-1', 'product_id' => 1, 'store_id' => 1, 'quantity' => 3, 'status' => 'reserved',
        ]);
    }

    #[Test]
    public function it_releases_a_reservation_and_decrements_reserved_stock(): void
    {
        $this->service->handle('order-1', 'cancelled');

        self::assertSame(0, $this->repository->findOneBy(Entity::Stock, [['product_id', '=', 1]])['reserved']);

        $reservation = $this->repository->findOneBy(Entity::StockReservation, [['order_id', '=', 'order-1']]);
        self::assertSame('released', $reservation['status']);

        $events = $this->repository->findBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.changed']]);
        self::assertCount(1, $events);
    }

    #[Test]
    public function releasing_an_already_released_order_is_a_no_op(): void
    {
        $this->service->handle('order-1', 'cancelled');
        $this->service->handle('order-1', 'cancelled');

        self::assertSame(0, $this->repository->findOneBy(Entity::Stock, [['product_id', '=', 1]])['reserved']);

        $events = $this->repository->findBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.changed']]);
        self::assertCount(1, $events, 'The second call must not emit another stock.changed event.');
    }

    #[Test]
    public function releasing_an_unknown_order_is_a_no_op(): void
    {
        $this->service->handle('unknown-order', 'cancelled');

        self::assertSame(3, $this->repository->findOneBy(Entity::Stock, [['product_id', '=', 1]])['reserved']);
    }
}
