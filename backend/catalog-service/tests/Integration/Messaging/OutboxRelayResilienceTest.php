<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Models\OutboxEvent;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Messaging\AmqpEventPublisher;
use App\Services\Messaging\AmqpMessageFactory;
use App\Services\Messaging\EventPublisherInterface;
use App\Services\Messaging\PublisherConfirms;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RabbitMqConnectionFactory;
use App\Services\Messaging\RelayOutboxService;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

final class OutboxRelayResilienceTest extends MessagingTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->channel()->queue_bind($this->amqpConfig->queue, $this->amqpConfig->exchange, 'test.outbox.resilience');
    }

    #[Test]
    public function a_row_stays_unpublished_while_the_broker_is_unreachable_and_recovers_once_it_is_back(): void
    {
        $eventId = (string) Str::uuid();
        $row = OutboxEvent::create([
            'event_id' => $eventId,
            'routing_key' => 'test.outbox.resilience',
            'payload' => ['ok' => true],
            'occurred_at' => now(),
            'published_at' => null,
            'attempts' => 0,
            'last_error' => null,
        ]);

        $unreachableConfig = new RabbitMqConfig(
            '127.0.0.1', 1, $this->amqpConfig->user, $this->amqpConfig->password,
            $this->amqpConfig->exchange, $this->amqpConfig->queue, $this->amqpConfig->retryExchange,
            $this->amqpConfig->requeueExchange, $this->amqpConfig->dlxExchange, $this->amqpConfig->dlqQueue,
        );
        $brokenPublisher = new AmqpEventPublisher(
            new RabbitMqConnectionFactory($unreachableConfig),
            $unreachableConfig,
            $this->app->make(AmqpMessageFactory::class),
            new PublisherConfirms,
        );

        self::assertSame(0, $this->relayOutbox($brokenPublisher), 'A failed batch must report no progress so the command sleeps.');

        $row->refresh();
        self::assertNull($row->published_at, 'Row must stay unpublished while the broker is unreachable.');
        self::assertSame(1, $row->attempts);
        self::assertNotNull($row->last_error);

        $workingPublisher = new AmqpEventPublisher($this->connections, $this->amqpConfig, $this->app->make(AmqpMessageFactory::class), new PublisherConfirms);
        self::assertSame(0, $this->relayOutbox($workingPublisher), 'A failed row must wait before the next attempt.');

        $this->travel(5)->seconds();
        $this->relayOutbox($workingPublisher);

        $row->refresh();
        self::assertNotNull($row->published_at, 'Row must be published once the broker is back.');

        $message = $this->waitForMessage($this->amqpConfig->queue);
        self::assertNotNull($message);
        self::assertSame($eventId, json_decode($message->getBody(), true)['eventId']);
    }

    private function relayOutbox(EventPublisherInterface $publisher): int
    {
        $relay = new RelayOutboxService(
            $this->app->make(OutboxRepositoryInterface::class),
            $publisher,
            $this->app->make(TransactionManagerInterface::class),
        );

        return $relay->execute();
    }
}
