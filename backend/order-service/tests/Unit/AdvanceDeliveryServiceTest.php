<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Delivery\AdvanceDeliveryDto;
use App\Dto\Order\NewOrderHistoryEntryDto;
use App\Dto\Order\OrderHistoryEntryResponseDto;
use App\Dto\Order\OrderResponseDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Enums\EventType;
use App\Enums\OrderStage;
use App\Enums\OrderStatus;
use App\Exceptions\DeliveryNotAvailableException;
use App\Exceptions\UnexpectedDeliveryStageException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Services\Config\DemoDeliveryConfig;
use App\Services\Delivery\AdvanceDeliveryService;
use App\Services\Delivery\DemoDeliveryService;
use App\Services\Delivery\TrackingNumberGenerator;
use DateTimeImmutable;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AdvanceDeliveryServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private MockInterface $orders;

    private MockInterface $history;

    private MockInterface $outbox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orders = Mockery::mock(OrderRepositoryInterface::class);
        $this->history = Mockery::mock(OrderHistoryRepositoryInterface::class);
        $this->outbox = Mockery::mock(OutboxRepositoryInterface::class);
    }

    #[Test]
    public function a_paid_order_is_packed_without_changing_its_status(): void
    {
        $this->givenOrder($this->order(OrderStatus::Confirmed, [OrderStage::Paid]));
        $this->orders->shouldNotReceive('setStatus', 'setTrackingNumber');
        $this->outbox->shouldNotReceive('record');
        $this->expectHistory(OrderStage::Packing);

        $this->service()->execute(new AdvanceDeliveryDto('order-1'));
    }

    #[Test]
    public function shipping_changes_the_status_sets_a_tracking_number_and_tells_the_others(): void
    {
        $this->givenOrder($this->order(OrderStatus::Confirmed, [OrderStage::Paid, OrderStage::Packing]));
        $this->orders->shouldReceive('setStatus')->once()->with('order-1', OrderStatus::Shipped);
        $this->orders->shouldReceive('setTrackingNumber')->once()->with('order-1', Mockery::pattern('/^NS\d{10}$/'));
        $this->outbox->shouldReceive('record')->once()
            ->withArgs(static fn (OutboxEventDto $event): bool => $event->type === EventType::OrderShipped);
        $this->expectHistory(OrderStage::Shipped);

        $this->service()->execute(new AdvanceDeliveryDto('order-1'));
    }

    #[Test]
    public function delivery_completes_the_order(): void
    {
        $this->givenOrder($this->order(OrderStatus::Shipped, [OrderStage::Shipped, OrderStage::InTransit, OrderStage::OutForDelivery]));
        $this->orders->shouldReceive('setStatus')->once()->with('order-1', OrderStatus::Completed);
        $this->outbox->shouldReceive('record')->once()
            ->withArgs(static fn (OutboxEventDto $event): bool => $event->type === EventType::OrderCompleted);
        $this->expectHistory(OrderStage::Delivered);

        $this->service()->execute(new AdvanceDeliveryDto('order-1'));
    }

    #[Test]
    #[DataProvider('statusesWithoutDelivery')]
    public function an_unpaid_closed_or_delivered_order_cannot_move(OrderStatus $status): void
    {
        $this->givenOrder($this->order($status, []));
        $this->history->shouldNotReceive('add');

        $this->expectException(DeliveryNotAvailableException::class);

        $this->service()->execute(new AdvanceDeliveryDto('order-1'));
    }

    public static function statusesWithoutDelivery(): array
    {
        return [
            'awaiting payment' => [OrderStatus::PaymentPending],
            'cancelled' => [OrderStatus::Cancelled],
            'payment failed' => [OrderStatus::PaymentFailed],
            'delivered' => [OrderStatus::Completed],
        ];
    }

    #[Test]
    public function a_stale_request_for_another_stage_changes_nothing(): void
    {
        $this->givenOrder($this->order(OrderStatus::Confirmed, [OrderStage::Paid]));
        $this->history->shouldNotReceive('add');

        $this->expectException(UnexpectedDeliveryStageException::class);

        $this->service()->execute(new AdvanceDeliveryDto('order-1', OrderStage::Shipped));
    }

    #[Test]
    public function without_demo_mode_nothing_moves_by_itself(): void
    {
        $this->orders->shouldNotReceive('getDueDeliveryIds');

        self::assertSame(0, (new DemoDeliveryService($this->orders, $this->service(), new DemoDeliveryConfig(false, 60)))->execute());
    }

    private function service(): AdvanceDeliveryService
    {
        $transactions = Mockery::mock(TransactionManagerInterface::class);
        $transactions->shouldReceive('transaction')->andReturnUsing(static fn (callable $callback): mixed => $callback());

        return new AdvanceDeliveryService($this->orders, $this->history, $this->outbox, $transactions, new TrackingNumberGenerator);
    }

    private function givenOrder(OrderResponseDto $order): void
    {
        $this->orders->shouldReceive('lockById')->andReturn($order);
        $this->orders->shouldReceive('getById')->andReturn($order);
    }

    private function expectHistory(OrderStage $stage): void
    {
        $this->history->shouldReceive('add')->once()
            ->withArgs(static fn (NewOrderHistoryEntryDto $entry): bool => $entry->stage === $stage);
    }

    private function order(OrderStatus $status, array $stages): OrderResponseDto
    {
        return new OrderResponseDto(
            id: 'order-1',
            userId: 7,
            userEmail: 'buyer@example.com',
            storeId: 1,
            status: $status,
            totalMinor: 1000,
            currency: 'USD',
            items: [],
            paymentIntentId: null,
            clientSecret: null,
            paymentExpiresAt: null,
            failureReason: null,
            createdAt: new DateTimeImmutable,
            history: array_map(
                static fn (OrderStage $stage): OrderHistoryEntryResponseDto => new OrderHistoryEntryResponseDto($stage, null, new DateTimeImmutable),
                $stages,
            ),
        );
    }
}
