<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Messaging\RetryMessageDto;
use App\Services\Messaging\AmqpMessageFactory;
use App\Services\Messaging\PublisherConfirms;
use App\Services\Messaging\RetryPublisher;
use PHPUnit\Framework\Attributes\Test;

final class RetryAndDlqTest extends MessagingTestCase
{
    private RetryPublisher $retryPublisher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->retryPublisher = new RetryPublisher($this->connections, $this->amqpConfig, $this->app->make(AmqpMessageFactory::class), new PublisherConfirms);
    }

    #[Test]
    public function a_failed_message_comes_back_to_the_main_queue_with_an_incremented_attempt(): void
    {
        $this->retryPublisher->scheduleRetry($this->message('event-1', 'order.created', attempt: 1));

        $message = $this->waitForMessage($this->amqpConfig->queue, 3000);

        self::assertNotNull($message, 'Expected the retried message to land back on the main queue.');

        $headers = $message->get('application_headers')->getNativeData();
        self::assertSame(2, $headers['x-attempt']);
        self::assertSame('order.created', $headers['x-event']);
    }

    #[Test]
    public function exhausting_retries_sends_the_message_to_the_dlq(): void
    {
        $this->retryPublisher->sendToDlq($this->message('event-2', 'stock.release_requested', attempt: 2));

        $message = $this->waitForMessage($this->amqpConfig->dlqQueue, 2000);

        self::assertNotNull($message, 'Expected the exhausted message to land on the DLQ.');

        $headers = $message->get('application_headers')->getNativeData();
        self::assertSame(2, $headers['x-attempt']);
    }

    private function message(string $eventId, string $event, int $attempt): RetryMessageDto
    {
        return new RetryMessageDto(new EventEnvelopeDto($eventId, $event, '', 1, []), $event, $attempt);
    }
}
