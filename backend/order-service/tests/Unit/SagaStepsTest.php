<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Payment\PaymentIntentDto;
use App\Dto\Payment\PaymentWebhookDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use App\Services\Config\OrderConfig;
use App\Services\Payment\AbandonPaymentService;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Saga\ConfirmPaymentService;
use App\Services\Saga\MarkStockReservedService;
use App\Services\Saga\RecordPaymentFailureService;
use App\Services\Saga\RejectReservationService;
use App\Services\Saga\StartPaymentService;
use DateTimeImmutable;
use DateTimeInterface;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Log\NullLogger;
use RuntimeException;

final class SagaStepsTest extends UnitTestCase
{
    #[Test]
    public function the_payment_window_ends_earlier_than_the_stock_reservation(): void
    {
        $this->orders->shouldReceive('lockById')->andReturn($this->order(OrderStatus::Created));
        $this->orders->shouldReceive('markStockReserved')->once()
            ->withArgs(static fn (string $id, DateTimeInterface $until): bool => $until->format('H:i:s') === '11:58:00');

        (new MarkStockReservedService($this->orders, $this->transactions(), new OrderConfig(120, 15)))
            ->execute('order-1', new DateTimeImmutable('2026-12-03 12:00:00'));
    }

    #[Test]
    public function a_late_reservation_answer_does_not_revive_a_cancelled_order(): void
    {
        $this->orders->shouldReceive('lockById')->andReturn($this->order(OrderStatus::Cancelled));
        $this->orders->shouldNotReceive('markStockReserved', 'close');

        (new MarkStockReservedService($this->orders, $this->transactions(), new OrderConfig(120, 15)))
            ->execute('order-1', new DateTimeImmutable);
        (new RejectReservationService($this->orders, $this->transactions(), $this->closeOrder()))->execute('order-1');

        self::assertSame([], $this->events);
    }

    #[Test]
    public function an_order_without_stock_is_cancelled_and_nothing_is_released(): void
    {
        $this->orders->shouldReceive('lockById')->andReturn($this->order(OrderStatus::Created));
        $this->orders->shouldReceive('close')->once()->with('order-1', OrderStatus::Cancelled, CloseReason::InsufficientStock);

        (new RejectReservationService($this->orders, $this->transactions(), $this->closeOrder()))->execute('order-1');

        self::assertSame(['order.cancelled'], $this->events);
        self::assertSame(['cancelled'], $this->stages);
    }

    #[Test]
    public function reserved_stock_starts_a_payment(): void
    {
        $order = $this->order(OrderStatus::StockReserved);
        $intent = new PaymentIntentDto('pi_1', 'secret');
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('createIntent')->once()->andReturn($intent);
        $gateway->shouldNotReceive('cancelIntent');
        $this->orders->shouldReceive('getById', 'lockById')->andReturn($order);
        $this->orders->shouldReceive('startPayment')->once()->with('order-1', $intent);

        $this->startPayment($gateway)->execute('order-1');
    }

    #[Test]
    public function a_payment_created_for_an_order_cancelled_meanwhile_is_abandoned(): void
    {
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('createIntent')->andReturn(new PaymentIntentDto('pi_1', 'secret'));
        $gateway->shouldReceive('cancelIntent')->once()->with('pi_1');
        $this->orders->shouldReceive('getById')->andReturn($this->order(OrderStatus::StockReserved));
        $this->orders->shouldReceive('lockById')->andReturn($this->order(OrderStatus::Cancelled));
        $this->orders->shouldNotReceive('startPayment');

        $this->startPayment($gateway)->execute('order-1');
    }

    #[Test]
    public function an_unreachable_provider_does_not_break_the_cancellation(): void
    {
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('cancelIntent')->once()->andThrow(new RuntimeException('down'));

        (new AbandonPaymentService($gateway, new NullLogger))->execute('pi_1');
    }

    #[Test]
    public function a_successful_payment_confirms_the_order_once(): void
    {
        $this->orders->shouldReceive('lockByPaymentIntentId')->andReturn(
            $this->order(OrderStatus::PaymentPending, 'pi_1', new DateTimeImmutable('+5 minutes')),
            $this->order(OrderStatus::Confirmed, 'pi_1'),
        );
        $this->orders->shouldReceive('setStatus')->once()->with('order-1', OrderStatus::Confirmed);
        $service = $this->confirmPayment();

        self::assertFalse($service->execute('pi_1'));
        self::assertFalse($service->execute('pi_1'));
        self::assertSame(['order.paid', 'order.confirmed'], $this->events);
        self::assertSame(['paid'], $this->stages);
    }

    #[Test]
    public function money_that_arrives_after_the_deadline_is_returned_and_the_stock_released(): void
    {
        $this->orders->shouldReceive('lockByPaymentIntentId')
            ->andReturn($this->order(OrderStatus::PaymentPending, 'pi_1', new DateTimeImmutable('-1 second')));
        $this->orders->shouldReceive('close')->once()->with('order-1', OrderStatus::PaymentFailed, CloseReason::PaymentExpired);

        self::assertTrue($this->confirmPayment()->execute('pi_1'));
        self::assertSame(['stock.release_requested', 'order.payment_failed'], $this->events);
    }

    #[Test]
    #[DataProvider('closedStatuses')]
    public function money_for_a_closed_order_is_returned(OrderStatus $status): void
    {
        $this->orders->shouldReceive('lockByPaymentIntentId')->andReturn($this->order($status, 'pi_1'));
        $this->orders->shouldNotReceive('setStatus', 'close');

        self::assertTrue($this->confirmPayment()->execute('pi_1'));
        self::assertSame([], $this->events);
    }

    public static function closedStatuses(): array
    {
        return ['cancelled' => [OrderStatus::Cancelled], 'payment failed' => [OrderStatus::PaymentFailed]];
    }

    #[Test]
    public function a_declined_card_keeps_the_order_payable(): void
    {
        $this->orders->shouldReceive('lockByPaymentIntentId')->andReturn($this->order(OrderStatus::PaymentPending, 'pi_1'));
        $this->orders->shouldReceive('setFailureReason')->once()->with('order-1', 'Your card has insufficient funds.');
        $this->orders->shouldNotReceive('setStatus', 'close');

        (new RecordPaymentFailureService($this->orders, $this->transactions()))->execute(
            new PaymentWebhookDto('evt_1', 'payment_intent.payment_failed', 'pi_1', 'Your card has insufficient funds.'),
        );
    }

    private function startPayment(PaymentGatewayInterface $gateway): StartPaymentService
    {
        return new StartPaymentService(
            $this->orders,
            $this->transactions(),
            $gateway,
            new AbandonPaymentService($gateway, new NullLogger),
        );
    }

    private function confirmPayment(): ConfirmPaymentService
    {
        return new ConfirmPaymentService($this->orders, $this->outbox(), $this->transactions(), $this->closeOrder(), $this->history());
    }
}
