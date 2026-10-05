<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Messaging;

use App\Infrastructure\Messaging\EventEnvelope;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EventEnvelopeTest extends TestCase
{
    #[Test]
    public function it_builds_an_envelope_from_an_outbox_row(): void
    {
        $envelope = EventEnvelope::fromOutboxRow([
            'event_id' => 'abc-123',
            'routing_key' => 'stock.changed',
            'occurred_at' => '2026-01-01 00:00:00',
            'payload' => '{"productId":1,"storeId":2}',
        ]);

        self::assertSame('abc-123', $envelope->eventId);
        self::assertSame('stock.changed', $envelope->type);
        self::assertSame('2026-01-01 00:00:00', $envelope->occurredAt);
        self::assertSame(1, $envelope->version);
        self::assertSame(['productId' => 1, 'storeId' => 2], $envelope->payload);
    }

    #[Test]
    public function it_parses_an_envelope_from_a_wire_body(): void
    {
        $body = json_encode([
            'eventId' => 'xyz-789',
            'type' => 'order.created',
            'occurredAt' => '2026-01-01T00:00:00+00:00',
            'version' => 1,
            'payload' => ['orderId' => 'order-1', 'storeId' => 1, 'items' => []],
        ]);

        $envelope = EventEnvelope::fromWireBody($body);

        self::assertSame('xyz-789', $envelope->eventId);
        self::assertSame('order.created', $envelope->type);
        self::assertSame('order-1', $envelope->payload['orderId']);
    }

    #[Test]
    public function round_tripping_through_to_array_and_back_preserves_data(): void
    {
        $original = EventEnvelope::fromOutboxRow([
            'event_id' => 'id-1',
            'routing_key' => 'product.created',
            'occurred_at' => '2026-01-01 00:00:00',
            'payload' => '{"id":5}',
        ]);

        $rebuilt = EventEnvelope::fromWireBody((string) json_encode($original->toArray()));

        self::assertEquals($original, $rebuilt);
    }
}
