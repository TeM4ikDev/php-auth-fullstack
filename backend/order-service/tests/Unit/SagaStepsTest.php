<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Dto\Payment\PaymentIntentDto;
use App\Dto\Payment\PaymentWebhookDto;
use App\Dto\Payment\StripeWebhookDto;
use App\Enums\CloseReason;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Repositories\Interfaces\StripeEventRepositoryInterface;
use App\Services\Config\OrderConfig;
use App\Services\Payment\AbandonPaymentService;
use App\Services\Payment\HandleStripeWebhookService;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Payment\ReconcilePaymentService;
use App\Services\Payment\RefundOrderService;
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
        $gateway->shouldReceive('succeededAt')->once()->andThrow(new RuntimeException('down'));

        $this->abandonPayment($gateway)->execute('pi_1');
    }

    #[Test]
    public function a_cancellation_that_fails_because_the_money_arrived_returns_it(): void
    {
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('cancelIntent')->andThrow(new RuntimeException('already succeeded'));
        $gateway->shouldReceive('succeededAt')->andReturn(new DateTimeImmutable);
        $gateway->shouldReceive('refund')->once()->with('pi_1');
        $this->orders->shouldReceive('lockByPaymentIntentId')->andReturn($this->order(OrderStatus::Cancelled, 'pi_1'));
        $this->orders->shouldReceive('getById', 'lockById')->andReturn($this->order(OrderStatus::Cancelled, 'pi_1', null, RefundStatus::Pending));
        $this->orders->shouldReceive('markRefundPending')->once();
        $this->orders->shouldReceive('markRefunded')->once()->with('order-1');

        $this->abandonPayment($gateway)->execute('pi_1');

        self::assertSame(['order.refunded'], $this->events);
    }

    #[Test]
    public function a_payment_made_in_time_confirms_the_order_even_when_it_is_noticed_late(): void
    {
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('succeededAt')->andReturn(new DateTimeImmutable('-10 minutes'));
        $gateway->shouldNotReceive('refund');
        $this->orders->shouldReceive('lockByPaymentIntentId')
            ->andReturn($this->order(OrderStatus::PaymentPending, 'pi_1', new DateTimeImmutable('-5 minutes')));
        $this->orders->shouldReceive('setStatus')->once()->with('order-1', OrderStatus::Confirmed);
        $this->orders->shouldNotReceive('close');

        self::assertTrue($this->reconcile($gateway)->execute('pi_1'));
    }

    private function reconcile(PaymentGatewayInterface $gateway): ReconcilePaymentService
    {
        return new ReconcilePaymentService(
            $gateway,
            $this->confirmPayment(),
            new RefundOrderService($this->orders, $this->outbox(), $this->transactions(), $gateway, new NullLogger),
        );
    }

    private function abandonPayment(PaymentGatewayInterface $gateway): AbandonPaymentService
    {
        return new AbandonPaymentService($gateway, $this->reconcile($gateway), new NullLogger);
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

        self::assertNull($service->execute('pi_1', new DateTimeImmutable));
        self::assertNull($service->execute('pi_1', new DateTimeImmutable));
        self::assertSame(['order.paid', 'order.confirmed'], $this->events);
        self::assertSame(['paid'], $this->stages);
    }

    #[Test]
    public function money_that_arrives_after_the_deadline_is_returned_and_the_stock_released(): void
    {
        $this->orders->shouldReceive('lockByPaymentIntentId')
            ->andReturn($this->order(OrderStatus::PaymentPending, 'pi_1', new DateTimeImmutable('-1 second')));
        $this->orders->shouldReceive('close')->once()->with('order-1', OrderStatus::PaymentFailed, CloseReason::PaymentExpired);
        $this->orders->shouldReceive('markRefundPending')->once()->with('order-1');

        self::assertSame('order-1', $this->confirmPayment()->execute('pi_1', new DateTimeImmutable));
        self::assertSame(['stock.release_requested', 'order.payment_failed'], $this->events);
    }

    #[Test]
    #[DataProvider('closedStatuses')]
    public function money_for_a_closed_order_is_returned(OrderStatus $status): void
    {
        $this->orders->shouldReceive('lockByPaymentIntentId')->andReturn($this->order($status, 'pi_1'));
        $this->orders->shouldNotReceive('setStatus', 'close');
        $this->orders->shouldReceive('markRefundPending')->once()->with('order-1');

        self::assertSame('order-1', $this->confirmPayment()->execute('pi_1', new DateTimeImmutable));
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
            new PaymentWebhookDto('evt_1', 'payment_intent.payment_failed', 'pi_1', 'Your card has insufficient funds.', new DateTimeImmutable),
        );
    }

    #[Test]
    public function a_delayed_webhook_for_a_payment_made_in_time_still_confirms_the_order(): void
    {
        $this->orders->shouldReceive('lockByPaymentIntentId')
            ->andReturn($this->order(OrderStatus::PaymentPending, 'pi_1', new DateTimeImmutable('-30 seconds')));
        $this->orders->shouldReceive('setStatus')->once()->with('order-1', OrderStatus::Confirmed);
        $this->orders->shouldNotReceive('close', 'markRefundPending');
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('parseWebhook')->andReturn(
            new PaymentWebhookDto('evt_1', 'payment_intent.succeeded', 'pi_1', null, new DateTimeImmutable('-2 minutes')),
        );
        $gateway->shouldNotReceive('refund');
        $events = Mockery::mock(StripeEventRepositoryInterface::class);
        $events->shouldReceive('isProcessed')->andReturnFalse();
        $events->shouldReceive('markProcessed')->once();

        (new HandleStripeWebhookService(
            $gateway,
            $events,
            $this->confirmPayment(),
            new RecordPaymentFailureService($this->orders, $this->transactions()),
            new RefundOrderService($this->orders, $this->outbox(), $this->transactions(), $gateway, new NullLogger),
        ))->execute(new StripeWebhookDto('{}', 'signature'));

        self::assertSame(['order.paid', 'order.confirmed'], $this->events);
    }

    private function startPayment(PaymentGatewayInterface $gateway): StartPaymentService
    {
        return new StartPaymentService(
            $this->orders,
            $this->transactions(),
            $gateway,
            $this->abandonPayment($gateway),
        );
    }

    private function confirmPayment(): ConfirmPaymentService
    {
        return new ConfirmPaymentService($this->orders, $this->outbox(), $this->transactions(), $this->closeOrder(), $this->history());
    }
}
