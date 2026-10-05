<?php

declare(strict_types=1);

namespace Tests\Unit\Messaging;

use App\Messaging\OutboxEventPublisher;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Doubles\InMemoryOutboxRepository;

final class OutboxEventPublisherTest extends TestCase
{
    #[Test]
    public function it_appends_a_row_instead_of_touching_rabbitmq_and_never_throws(): void
    {
        $outbox = new InMemoryOutboxRepository();
        $publisher = new OutboxEventPublisher($outbox);

        $publisher->publish('user.registered', ['id' => 1, 'name' => 'Artem', 'email' => 'artem@example.com']);

        self::assertCount(1, $outbox->rows);
        $row = $outbox->rows[0];

        self::assertSame('user.registered', $row['routing_key']);
        self::assertNull($row['published_at']);
        self::assertSame(['id' => 1, 'name' => 'Artem', 'email' => 'artem@example.com'], json_decode((string) $row['payload'], true));
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            (string) $row['event_id'],
        );
    }
}
