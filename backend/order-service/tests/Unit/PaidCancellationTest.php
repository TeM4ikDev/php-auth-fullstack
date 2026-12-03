<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Order\CloseOrderDto;
use App\Dto\Order\OrderResponseDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Payment\RefundOrderService;
use DateTimeImmutable;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use RuntimeException;

final class PaidCancellationTest extends UnitTestCase
{
    #[Test]
    public function cancelling_a_paid_order_asks_for_the_goods_and_the_money_back(): void
    {
        $this->orders->shouldReceive('close')->once();
        $this->orders->shouldReceive('markRefundPending')->once()->with('order-1');

        $this->closeOrder()->execute(new CloseOrderDto($this->order(OrderStatus::Confirmed, 'pi_1'), OrderStatus::Cancelled, CloseReason::CancelledByUser));

        self::assertSame(['stock.return_requested', 'order.cancelled'], $this->events);
    }

    #[Test]
    public function a_shipped_order_cannot_be_cancelled(): void
    {
        $this->orders->shouldNotReceive('close', 'markRefundPending');

        $this->expectException(InvalidStatusTransitionException::class);

        $this->closeOrder()->execute(new CloseOrderDto($this->order(OrderStatus::Shipped, 'pi_1'), OrderStatus::Cancelled, CloseReason::CancelledByUser));
    }

    #[Test]
    public function a_refund_is_recorded_once_the_provider_accepted_it(): void
    {
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('refund')->once()->with('pi_1');
        $this->orders->shouldReceive('getById', 'lockById')->andReturn($this->pending());
        $this->orders->shouldReceive('markRefunded')->once()->with('order-1');

        self::assertTrue($this->refund($gateway)->execute('order-1'));
        self::assertSame(['order.refunded'], $this->events);
    }

    #[Test]
    public function a_failed_refund_stays_pending(): void
    {
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('refund')->andThrow(new RuntimeException('provider is down'));
        $this->orders->shouldReceive('getById')->andReturn($this->pending());
        $this->orders->shouldNotReceive('markRefunded');

        self::assertFalse($this->refund($gateway)->execute('order-1'));
        self::assertSame([], $this->events);
    }

    private function refund(PaymentGatewayInterface $gateway): RefundOrderService
    {
        return new RefundOrderService($this->orders, $this->outbox(), $this->transactions(), $gateway, new NullLogger);
    }

    private function pending(): OrderResponseDto
    {
        return new OrderResponseDto(
            id: 'order-1',
            userId: 7,
            userEmail: 'buyer@example.com',
            storeId: 1,
            status: OrderStatus::Cancelled,
            totalMinor: 2500,
            currency: 'USD',
            items: [],
            paymentIntentId: 'pi_1',
            clientSecret: null,
            paymentExpiresAt: null,
            failureReason: 'order_cancelled',
            createdAt: new DateTimeImmutable,
            refundStatus: RefundStatus::Pending,
        );
    }
}
