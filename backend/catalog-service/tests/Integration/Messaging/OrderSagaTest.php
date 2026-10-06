<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Messaging\AmqpEventPublisher;
use App\Messaging\EventPublisherInterface;
use App\Messaging\Handler\OrderCreatedHandler;
use App\Messaging\Handler\StockReleaseRequestedHandler;
use App\Models\Category;
use App\Models\OutboxEvent;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Store;
use App\Console\Commands\OutboxRelayCommand;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

final class OrderSagaTest extends MessagingTestCase
{
    private OrderCreatedHandler $orderCreated;

    private StockReleaseRequestedHandler $releaseRequested;

    private int $storeId;

    private int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(EventPublisherInterface::class, fn () => new AmqpEventPublisher($this->connections, $this->amqpConfig));

        $this->orderCreated = $this->app->make(OrderCreatedHandler::class);
        $this->releaseRequested = $this->app->make(StockReleaseRequestedHandler::class);

        // Биндим ДО публикации — topic exchange не доставит сообщение в очередь без привязки.
        $this->channel()->queue_bind($this->amqpConfig->queue, $this->amqpConfig->exchange, 'stock.reserved');
        $this->channel()->queue_bind($this->amqpConfig->queue, $this->amqpConfig->exchange, 'stock.changed');

        $store = Store::create(['name' => 'Saga Store', 'slug' => 'saga-' . bin2hex(random_bytes(4)), 'currency' => 'USD', 'status' => 'active']);
        $category = Category::create(['store_id' => $store->id, 'parent_id' => null, 'name' => 'Cat', 'slug' => 'cat-' . bin2hex(random_bytes(4)), 'position' => 0]);
        $product = Product::create([
            'store_id' => $store->id, 'category_id' => $category->id, 'sku' => 'SKU-' . bin2hex(random_bytes(4)),
            'slug' => 'prod-' . bin2hex(random_bytes(4)), 'name' => 'Product', 'price_minor' => 100,
            'currency' => 'USD', 'status' => 'active',
        ]);
        Stock::create(['product_id' => $product->id, 'store_id' => $store->id, 'quantity' => 10, 'reserved' => 0]);

        $this->storeId = $store->id;
        $this->productId = $product->id;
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

        self::assertSame(3, Stock::query()->where('product_id', $this->productId)->first()->reserved);

        $this->relayOutbox();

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

        self::assertSame(0, Stock::query()->where('product_id', $this->productId)->first()->reserved);

        $failures = OutboxEvent::query()->where('routing_key', 'stock.reservation_failed')->count();
        self::assertSame(1, $failures);
    }

    #[Test]
    public function redelivering_the_same_event_id_does_not_reserve_twice(): void
    {
        $orderId = 'order-' . bin2hex(random_bytes(4));
        $payload = ['orderId' => $orderId, 'storeId' => $this->storeId, 'items' => [['productId' => $this->productId, 'quantity' => 2]]];
        $eventId = (string) Str::uuid();

        $this->orderCreated->handle($eventId, $payload);
        $this->orderCreated->handle($eventId, $payload);

        self::assertSame(2, Stock::query()->where('product_id', $this->productId)->first()->reserved, 'Second delivery with the same eventId must be a no-op.');

        $reservedEvents = OutboxEvent::query()->where('routing_key', 'stock.reserved')->count();
        self::assertSame(1, $reservedEvents);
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

        self::assertSame(0, Stock::query()->where('product_id', $this->productId)->first()->reserved);

        // повторная доставка — no-op, без второго stock.changed сверх тех, что уже были записаны
        $before = OutboxEvent::query()->where('routing_key', 'stock.changed')->count();
        $this->releaseRequested->handle($releaseEventId, ['orderId' => $orderId, 'reason' => 'payment_failed']);
        $after = OutboxEvent::query()->where('routing_key', 'stock.changed')->count();

        self::assertSame($before, $after);
    }

    private function relayOutbox(): void
    {
        $command = $this->app->make(OutboxRelayCommand::class);
        $relay = new \ReflectionMethod($command, 'relayBatch');
        $relay->setAccessible(true);
        $relay->invoke($command);
    }
}
