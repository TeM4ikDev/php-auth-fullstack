<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Application\Service\PublishOutboxBatch;
use App\Domain\Entity;
use App\Infrastructure\Messaging\AmqpEventPublisher;
use App\Infrastructure\Messaging\RabbitMqConfig;
use App\Infrastructure\Messaging\RabbitMqConnectionFactory;
use App\Infrastructure\Repository\CriteriaCompiler;
use App\Infrastructure\Repository\QueryBuilderCatalogRepository;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

final class OutboxRelayResilienceTest extends MessagingTestCase
{
    private QueryBuilderCatalogRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new QueryBuilderCatalogRepository($this->connection, new CriteriaCompiler());
        $this->channel()->queue_bind($this->amqpConfig->queue, $this->amqpConfig->exchange, 'test.outbox.resilience');
    }

    #[Test]
    public function a_row_stays_unpublished_while_the_broker_is_unreachable_and_recovers_once_it_is_back(): void
    {
        $eventId = (string) Str::uuid();
        $outboxId = $this->repository->insert(Entity::OutboxEvent, [
            'event_id' => $eventId,
            'routing_key' => 'test.outbox.resilience',
            'payload' => json_encode(['ok' => true]),
            'occurred_at' => date('Y-m-d H:i:s'),
            'published_at' => null,
            'attempts' => 0,
            'last_error' => null,
        ]);

        $unreachableConfig = new RabbitMqConfig(
            '127.0.0.1', 1, $this->amqpConfig->user, $this->amqpConfig->password,
            $this->amqpConfig->exchange, $this->amqpConfig->queue, $this->amqpConfig->retryExchange,
            $this->amqpConfig->requeueExchange, $this->amqpConfig->dlxExchange, $this->amqpConfig->dlqQueue,
        );
        $brokenPublisher = new AmqpEventPublisher(new RabbitMqConnectionFactory($unreachableConfig), $unreachableConfig);
        $brokenRelay = new PublishOutboxBatch($this->repository, $brokenPublisher);

        $brokenRelay->handle(10);

        $row = $this->repository->find(Entity::OutboxEvent, $outboxId);
        self::assertNull($row['published_at'], 'Row must stay unpublished while the broker is unreachable.');
        self::assertSame(1, $row['attempts']);
        self::assertNotNull($row['last_error']);

        // "Брокер снова доступен" — тот же relay, но с рабочим publisher'ом.
        $workingPublisher = new AmqpEventPublisher($this->connections, $this->amqpConfig);
        $workingRelay = new PublishOutboxBatch($this->repository, $workingPublisher);
        $workingRelay->handle(10);

        $row = $this->repository->find(Entity::OutboxEvent, $outboxId);
        self::assertNotNull($row['published_at'], 'Row must be published once the broker is back.');

        $message = $this->waitForMessage($this->amqpConfig->queue);
        self::assertNotNull($message);
        self::assertSame($eventId, json_decode($message->getBody(), true)['eventId']);
    }
}
