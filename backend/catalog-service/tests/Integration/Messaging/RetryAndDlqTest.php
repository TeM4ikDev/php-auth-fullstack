<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Infrastructure\Messaging\RetryPublisher;
use PHPUnit\Framework\Attributes\Test;

final class RetryAndDlqTest extends MessagingTestCase
{
    private RetryPublisher $retryPublisher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->retryPublisher = new RetryPublisher($this->connections, $this->amqpConfig);
    }

    #[Test]
    public function a_failed_message_comes_back_to_the_main_queue_with_an_incremented_attempt(): void
    {
        $this->retryPublisher->scheduleRetry('event-1', 'order.created', ['eventId' => 'event-1'], failedAttempt: 1);

        // TTL retry-очереди 1 — 200мс, затем fanout requeue возвращает сообщение в основную очередь.
        $message = $this->waitForMessage($this->amqpConfig->queue, 3000);

        self::assertNotNull($message, 'Expected the retried message to land back on the main queue.');

        $headers = $message->get('application_headers')->getNativeData();
        self::assertSame(2, $headers['x-attempt']);
        self::assertSame('order.created', $headers['x-event']);
    }

    #[Test]
    public function exhausting_retries_sends_the_message_to_the_dlq(): void
    {
        // maxAttempts=2 в тестовом RetryConfig — попытка 2 уже исчерпана.
        $this->retryPublisher->sendToDlq('event-2', 'stock.release_requested', ['eventId' => 'event-2'], attempt: 2);

        $message = $this->waitForMessage($this->amqpConfig->dlqQueue, 2000);

        self::assertNotNull($message, 'Expected the exhausted message to land on the DLQ.');

        $headers = $message->get('application_headers')->getNativeData();
        self::assertSame(2, $headers['x-attempt']);
    }
}
