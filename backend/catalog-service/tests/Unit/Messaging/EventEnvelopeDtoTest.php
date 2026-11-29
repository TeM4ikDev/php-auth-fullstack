<?php

declare(strict_types=1);

namespace Tests\Unit\Messaging;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Dto\Outbox\OutboxMessageResponseDto;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EventEnvelopeDtoTest extends TestCase
{
    #[Test]
    public function it_builds_an_envelope_from_an_outbox_message(): void
    {
        $envelope = EventEnvelopeDto::fromOutboxMessage(
            new OutboxMessageResponseDto(1, 'abc-123', 'stock.changed', '2026-01-01 00:00:00', ['productId' => 1, 'storeId' => 2]),
        );

        self::assertSame('abc-123', $envelope->eventId);
        self::assertSame('stock.changed', $envelope->type);
        self::assertSame('2026-01-01 00:00:00', $envelope->occurredAt);
        self::assertSame(1, $envelope->version);
        self::assertSame(['productId' => 1, 'storeId' => 2], $envelope->payload);
    }

    #[Test]
    public function it_parses_an_envelope_from_a_wire_body(): void
    {
        $body = (string) json_encode([
            'eventId' => 'xyz-789',
            'type' => 'order.created',
            'occurredAt' => '2026-01-01T00:00:00+00:00',
            'version' => 1,
            'payload' => ['orderId' => 'order-1', 'storeId' => 1, 'items' => []],
        ]);

        $envelope = EventEnvelopeDto::fromWireBody($body);

        self::assertSame('xyz-789', $envelope->eventId);
        self::assertSame('order.created', $envelope->type);
        self::assertSame('order-1', $envelope->payload['orderId']);
    }

    #[Test]
    public function only_the_current_version_is_supported(): void
    {
        self::assertTrue(EventEnvelopeDto::fromWireBody('{"version":1}')->hasSupportedVersion());
        self::assertFalse(EventEnvelopeDto::fromWireBody('{"version":2}')->hasSupportedVersion());
    }

    #[Test]
    public function round_tripping_through_to_array_and_back_preserves_data(): void
    {
        $original = EventEnvelopeDto::fromOutboxMessage(
            new OutboxMessageResponseDto(1, 'id-1', 'product.created', '2026-01-01 00:00:00', ['id' => 5]),
        );

        $rebuilt = EventEnvelopeDto::fromWireBody((string) json_encode($original->toArray()));

        self::assertEquals($original, $rebuilt);
    }
}
