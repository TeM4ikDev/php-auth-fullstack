<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Order\CloseOrderService;
use DateTimeImmutable;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;

abstract class UnitTestCase extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected MockInterface $orders;

    protected array $events = [];

    protected array $stages = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->orders = Mockery::mock(OrderRepositoryInterface::class);
        $this->events = [];
        $this->stages = [];
    }

    protected function outbox(): OutboxRepositoryInterface
    {
        $outbox = Mockery::mock(OutboxRepositoryInterface::class);
        $outbox->shouldReceive('record')->andReturnUsing(function (OutboxEventDto $event): void {
            $this->events[] = $event->type->value;
        });

        return $outbox;
    }

    protected function history(): OrderHistoryRepositoryInterface
    {
        $history = Mockery::mock(OrderHistoryRepositoryInterface::class);
        $history->shouldReceive('add')->andReturnUsing(function (NewOrderHistoryEntryDto $entry): void {
            $this->stages[] = $entry->stage->value;
        });

        return $history;
    }

    protected function transactions(): TransactionManagerInterface
    {
        $transactions = Mockery::mock(TransactionManagerInterface::class);
        $transactions->shouldReceive('transaction')->andReturnUsing(static fn (callable $callback): mixed => $callback());

        return $transactions;
    }

    protected function closeOrder(): CloseOrderService
    {
        return new CloseOrderService($this->orders, $this->outbox(), $this->history());
    }

    protected function order(
        OrderStatus $status,
        ?string $paymentIntentId = null,
        ?DateTimeImmutable $paymentExpiresAt = null,
        ?RefundStatus $refundStatus = null,
    ): OrderResponseDto {
        return new OrderResponseDto(
            id: 'order-1',
            userId: 7,
            userEmail: 'buyer@example.com',
            storeId: 1,
            status: $status,
            totalMinor: 2500,
            currency: 'USD',
            items: [],
            paymentIntentId: $paymentIntentId,
            clientSecret: null,
            paymentExpiresAt: $paymentExpiresAt,
            failureReason: null,
            createdAt: new DateTimeImmutable,
            refundStatus: $refundStatus,
        );
    }
}
