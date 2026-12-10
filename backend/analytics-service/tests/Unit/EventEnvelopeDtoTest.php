<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Messaging\EventEnvelopeDto;
use App\Exceptions\InvalidEventPayloadException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EventEnvelopeDtoTest extends TestCase
{
    #[Test]
    public function a_complete_envelope_is_parsed(): void
    {
        $body = (string) json_encode(['eventId' => 'e-1', 'type' => 'order.created', 'occurredAt' => '2026-01-01T00:00:00+00:00', 'version' => 1, 'payload' => ['orderId' => 'o-1']]);

        $envelope = EventEnvelopeDto::fromWireBody($body);

        self::assertSame('e-1', $envelope->eventId);
        self::assertSame('order.created', $envelope->type);
        self::assertTrue($envelope->hasSupportedVersion());
        self::assertSame(['orderId' => 'o-1'], $envelope->payload);
    }

    #[Test]
    #[DataProvider('invalidEnvelopes')]
    public function an_incomplete_envelope_is_rejected(string $body): void
    {
        $this->expectException(InvalidEventPayloadException::class);

        EventEnvelopeDto::fromWireBody($body);
    }

    public static function invalidEnvelopes(): array
    {
        $valid = ['eventId' => 'e-1', 'type' => 'order.created', 'occurredAt' => '2026-01-01T00:00:00+00:00', 'version' => 1, 'payload' => []];

        return [
            'empty object' => ['{}'],
            'no event id' => [self::without($valid, 'eventId')],
            'empty event id' => [(string) json_encode(['eventId' => ''] + $valid)],
            'no type' => [self::without($valid, 'type')],
            'no date' => [self::without($valid, 'occurredAt')],
            'unreadable date' => [(string) json_encode(['occurredAt' => 'not a date'] + $valid)],
            'no version' => [self::without($valid, 'version')],
            'version as text' => [(string) json_encode(['version' => '1'] + $valid)],
            'no payload' => [self::without($valid, 'payload')],
            'payload as text' => [(string) json_encode(['payload' => 'text'] + $valid)],
        ];
    }

    private static function without(array $envelope, string $field): string
    {
        unset($envelope[$field]);

        return (string) json_encode($envelope);
    }
}
