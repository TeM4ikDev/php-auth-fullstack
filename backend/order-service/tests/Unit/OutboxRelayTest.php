<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Outbox\OutboxMessageResponseDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Messaging\EventPublisherInterface;
use App\Services\Messaging\RelayOutboxService;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class OutboxRelayTest extends TestCase
{
    #[Test]
    public function a_message_the_broker_did_not_accept_stays_for_a_later_attempt(): void
    {
        $outbox = Mockery::mock(OutboxRepositoryInterface::class);
        $outbox->shouldReceive('lockUnpublished')->andReturn([
            new OutboxMessageResponseDto(1, 'event-1', 'order.created', '2026-12-03 10:00:00+00', []),
        ]);
        $outbox->shouldReceive('markFailed')->once()->withSomeOfArgs(1, 'broker down');
        $outbox->shouldNotReceive('markPublished');
        $publisher = Mockery::mock(EventPublisherInterface::class);
        $publisher->shouldReceive('publish')->andThrow(new RuntimeException('broker down'));

        $transactions = Mockery::mock(TransactionManagerInterface::class);
        $transactions->shouldReceive('transaction')->andReturnUsing(static fn (callable $callback): mixed => $callback());

        self::assertSame(0, (new RelayOutboxService($outbox, $publisher, $transactions))->execute());
    }
}
