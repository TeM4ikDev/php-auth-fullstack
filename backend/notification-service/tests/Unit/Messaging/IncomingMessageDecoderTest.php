<?php

declare(strict_types=1);

namespace Tests\Unit\Messaging;

use App\Messaging\IncomingMessageDecoder;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IncomingMessageDecoderTest extends TestCase
{
    #[Test]
    public function it_reads_the_type_and_ids_from_an_envelope(): void
    {
        $body = json_encode(['eventId' => 'e-1', 'type' => 'user.registered', 'payload' => ['email' => 'a@b.com']]);

        $event = (new IncomingMessageDecoder())->decode((string) $body, [], 'ignored');

        self::assertSame('user.registered', $event->type);
        self::assertSame('e-1', $event->eventId);
        self::assertSame(1, $event->attempt);
        self::assertSame(['email' => 'a@b.com'], $event->payload->toArray());
    }

    #[Test]
    public function it_reads_a_retried_message_from_its_headers(): void
    {
        $headers = ['x-event' => 'user.registered', 'x-attempt' => 3, 'x-notification-id' => 'n-1', 'x-event-id' => 'e-1'];

        $event = (new IncomingMessageDecoder())->decode('{"email":"a@b.com"}', $headers, '');

        self::assertSame('user.registered', $event->type);
        self::assertSame(3, $event->attempt);
        self::assertSame('n-1', $event->notificationId);
        self::assertSame('e-1', $event->eventId);
    }
}
