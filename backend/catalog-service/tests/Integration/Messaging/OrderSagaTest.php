<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Application\Service\PublishOutboxBatch;
use App\Application\Service\ReleaseStock;
use App\Application\Service\ReserveStock;
use App\Domain\Entity;
use App\Infrastructure\Messaging\AmqpEventPublisher;
use App\Infrastructure\Messaging\Handler\OrderCreatedHandler;
use App\Infrastructure\Messaging\Handler\StockReleaseRequestedHandler;
use App\Infrastructure\Messaging\OutboxWriter;
use App\Infrastructure\Messaging\ProcessedEventGuard;
use App\Infrastructure\Repository\CriteriaCompiler;
use App\Infrastructure\Repository\QueryBuilderCatalogRepository;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

final class OrderSagaTest extends MessagingTestCase
{
    private QueryBuilderCatalogRepository $repository;

    private OrderCreatedHandler $orderCreated;

    private StockReleaseRequestedHandler $releaseRequested;

    private PublishOutboxBatch $publishOutboxBatch;

    private int $storeId;

    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new QueryBuilderCatalogRepository($this->connection, new CriteriaCompiler());
        $outbox = new OutboxWriter($this->repository);
        $guard = new ProcessedEventGuard($this->connection);

        $this->orderCreated = new OrderCreatedHandler($this->repository, $guard, new ReserveStock($this->repository, $outbox));
        $this->releaseRequested = new StockReleaseRequestedHandler($this->repository, $guard, new ReleaseStock($this->repository, $outbox));

        $publisher = new AmqpEventPublisher($this->connections, $this->amqpConfig);
        $this->publishOutboxBatch = new PublishOutboxBatch($this->repository, $publisher);

        // Биндим ДО публикации — topic exchange не доставит сообщение в очередь без привязки.
        $this->channel()->queue_bind($this->amqpConfig->queue, $this->amqpConfig->exchange, 'stock.reserved');
        $this->channel()->queue_bind($this->amqpConfig->queue, $this->amqpConfig->exchange, 'stock.changed');

        $now = date('Y-m-d H:i:s');
        $this->storeId = $this->repository->insert(Entity::Store, [
            'name' => 'Saga Store', 'slug' => 'saga-' . bin2hex(random_bytes(4)),
            'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $categoryId = $this->repository->insert(Entity::Category, [
            'store_id' => $this->storeId, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)),
            'position' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->productId = $this->repository->insert(Entity::Product, [
            'store_id' => $this->storeId, 'category_id' => $categoryId, 'sku' => 'SKU-' . bin2hex(random_bytes(4)),
            'slug' => 'prod-' . bin2hex(random_bytes(4)), 'name' => 'Product', 'description' => null,
            'price_minor' => 100, 'currency' => 'USD', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->repository->insert(Entity::Stock, [
            'product_id' => $this->productId, 'store_id' => $this->storeId, 'quantity' => 10, 'reserved' => 0, 'updated_at' => $now,
        ]);
    }

    #[Test]
    public function order_created_reserves_stock_and_publishes_stock_reserved(): void
    {
        $orderId = 'order-' . bin2hex(random_bytes(4));

        $this->orderCreated->handle((string) Str::uuid(), [
            'orderId' => $orderId,
            'storeId' => $this->storeId,
            'items' => [['productId' => $this->productId, 'quantity' => 3]],
        ]);

        $stock = $this->repository->findOneBy(Entity::Stock, [['product_id', '=', $this->productId]]);
        self::assertSame(3, $stock['reserved']);

        $this->publishOutboxBatch->handle(10);

        // Релей шлёт stock.changed (на каждую позицию) и stock.reserved (один раз, с orderId) —
        // порядок публикации не гарантирован клиентским кодом теста, поэтому разбираем оба.
        $bodies = [];

        for ($i = 0; $i < 2; $i++) {
            $message = $this->waitForMessage($this->amqpConfig->queue);

            if ($message === null) {
                break;
            }

            $bodies[] = json_decode($message->getBody(), true);
        }

        $reserved = array_values(array_filter($bodies, static fn (array $b): bool => $b['type'] === 'stock.reserved'));

        self::assertCount(1, $reserved, 'Expected exactly one stock.reserved message.');
        self::assertSame($orderId, $reserved[0]['payload']['orderId']);
    }

    #[Test]
    public function order_created_with_insufficient_stock_leaves_reserved_untouched(): void
    {
        $orderId = 'order-' . bin2hex(random_bytes(4));

        $this->orderCreated->handle((string) Str::uuid(), [
            'orderId' => $orderId,
            'storeId' => $this->storeId,
            'items' => [['productId' => $this->productId, 'quantity' => 999]],
        ]);

        $stock = $this->repository->findOneBy(Entity::Stock, [['product_id', '=', $this->productId]]);
        self::assertSame(0, $stock['reserved']);

        $failures = $this->repository->findBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.reservation_failed']]);
        self::assertCount(1, $failures);
    }

    #[Test]
    public function redelivering_the_same_event_id_does_not_reserve_twice(): void
    {
        $orderId = 'order-' . bin2hex(random_bytes(4));
        $payload = ['orderId' => $orderId, 'storeId' => $this->storeId, 'items' => [['productId' => $this->productId, 'quantity' => 2]]];
        $eventId = (string) Str::uuid();

        $this->orderCreated->handle($eventId, $payload);
        $this->orderCreated->handle($eventId, $payload);

        $stock = $this->repository->findOneBy(Entity::Stock, [['product_id', '=', $this->productId]]);
        self::assertSame(2, $stock['reserved'], 'Second delivery with the same eventId must be a no-op.');

        $reservedEvents = $this->repository->findBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.reserved']]);
        self::assertCount(1, $reservedEvents);
    }

    #[Test]
    public function stock_release_requested_frees_the_reservation_and_is_idempotent(): void
    {
        $orderId = 'order-' . bin2hex(random_bytes(4));
        $this->orderCreated->handle((string) Str::uuid(), [
            'orderId' => $orderId, 'storeId' => $this->storeId,
            'items' => [['productId' => $this->productId, 'quantity' => 4]],
        ]);

        $releaseEventId = (string) Str::uuid();
        $this->releaseRequested->handle($releaseEventId, ['orderId' => $orderId, 'reason' => 'payment_failed']);

        $stock = $this->repository->findOneBy(Entity::Stock, [['product_id', '=', $this->productId]]);
        self::assertSame(0, $stock['reserved']);

        // повторная доставка — no-op, без второго stock.changed сверх тех, что уже были записаны
        $before = $this->repository->countBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.changed']]);
        $this->releaseRequested->handle($releaseEventId, ['orderId' => $orderId, 'reason' => 'payment_failed']);
        $after = $this->repository->countBy(Entity::OutboxEvent, [['routing_key', '=', 'stock.changed']]);

        self::assertSame($before, $after);
    }
}
