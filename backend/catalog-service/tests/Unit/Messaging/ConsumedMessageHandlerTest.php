<?php

declare(strict_types=1);

namespace Tests\Unit\Messaging;

use App\Dto\Messaging\RetryMessageDto;
use App\Events\OrderCreatedEvent;
use App\Events\OrderPaidEvent;
use App\Events\StockReleaseRequestedEvent;
use App\Services\Messaging\ConsumedMessageHandler;
use App\Services\Messaging\RetryConfig;
use App\Services\Messaging\RetryPublisherInterface;
use Illuminate\Events\Dispatcher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ConsumedMessageHandlerTest extends TestCase
{
    private const ORDER = ['orderId' => 'o-1', 'storeId' => 2, 'items' => [['productId' => 3, 'quantity' => 4]]];

    private Dispatcher $events;

    private array $dispatched = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->events = new Dispatcher;

        foreach ([OrderCreatedEvent::class, OrderPaidEvent::class, StockReleaseRequestedEvent::class] as $event) {
            $this->events->listen($event, function (object $received): void {
                $this->dispatched[] = $received;
            });
        }
    }

    #[Test]
    public function an_order_is_turned_into_an_event_with_typed_items(): void
    {
        $problem = $this->handler($this->silentPublisher())->handle($this->body('order.created', self::ORDER), []);

        self::assertNull($problem);
        self::assertInstanceOf(OrderCreatedEvent::class, $this->dispatched[0]);
        self::assertSame('e-1', $this->dispatched[0]->eventId);
        self::assertSame(4, $this->dispatched[0]->items[0]['quantity']);
    }

    #[Test]
    public function a_payment_is_turned_into_an_event(): void
    {
        $this->handler($this->silentPublisher())->handle($this->body('order.paid', ['orderId' => 'o-1']), []);

        self::assertInstanceOf(OrderPaidEvent::class, $this->dispatched[0]);
        self::assertSame('o-1', $this->dispatched[0]->orderId);
    }

    #[Test]
    public function the_event_header_wins_over_the_body_after_a_retry(): void
    {
        $this->handler($this->silentPublisher())->handle(
            $this->body('order.created', ['orderId' => 'o-1']),
            ['x-event' => 'stock.release_requested', 'x-attempt' => 2],
        );

        self::assertInstanceOf(StockReleaseRequestedEvent::class, $this->dispatched[0]);
    }

    #[Test]
    public function a_body_that_is_not_json_is_dropped(): void
    {
        $problem = $this->handler($this->silentPublisher())->handle('{broken', []);

        self::assertStringContainsString('Malformed message', (string) $problem);
        self::assertSame([], $this->dispatched);
    }

    #[Test]
    public function an_unknown_event_is_ignored(): void
    {
        $problem = $this->handler($this->silentPublisher())->handle($this->body('payment.captured', []), []);

        self::assertStringContainsString('Unknown event', (string) $problem);
        self::assertSame([], $this->dispatched);
    }

    #[Test]
    public function an_unsupported_version_goes_straight_to_the_dlq(): void
    {
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::once())->method('sendToDlq');
        $publisher->expects(self::never())->method('scheduleRetry');

        $this->handler($publisher)->handle($this->body('order.created', self::ORDER, version: 2), []);

        self::assertSame([], $this->dispatched);
    }

    #[Test]
    public function a_failing_listener_schedules_a_retry_for_the_same_attempt(): void
    {
        $this->failOnOrder();
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::once())
            ->method('scheduleRetry')
            ->with(self::callback(static fn (RetryMessageDto $message): bool => $message->attempt === 2));
        $publisher->expects(self::never())->method('sendToDlq');

        $this->handler($publisher)->handle($this->body('order.created', self::ORDER), ['x-attempt' => 2]);
    }

    #[Test]
    public function exhausted_attempts_go_to_the_dlq(): void
    {
        $this->failOnOrder();
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::once())->method('sendToDlq');
        $publisher->expects(self::never())->method('scheduleRetry');

        $this->handler($publisher)->handle($this->body('order.created', self::ORDER), ['x-attempt' => 4]);
    }

    private function failOnOrder(): void
    {
        $this->events->listen(OrderCreatedEvent::class, static fn () => throw new RuntimeException('database down'));
    }

    private function silentPublisher(): RetryPublisherInterface
    {
        $publisher = $this->createMock(RetryPublisherInterface::class);
        $publisher->expects(self::never())->method('scheduleRetry');
        $publisher->expects(self::never())->method('sendToDlq');

        return $publisher;
    }

    private function handler(RetryPublisherInterface $publisher): ConsumedMessageHandler
    {
        return new ConsumedMessageHandler($publisher, new RetryConfig(3, [1, 1, 1]), $this->events);
    }

    private function body(string $type, array $payload, int $version = 1): string
    {
        return (string) json_encode(['eventId' => 'e-1', 'type' => $type, 'occurredAt' => '2026-01-01T00:00:00+00:00', 'version' => $version, 'payload' => $payload]);
    }
}
