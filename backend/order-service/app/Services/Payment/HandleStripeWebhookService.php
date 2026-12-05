<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Dto\Payment\PaymentWebhookDto;
use App\Dto\Payment\StripeWebhookDto;
use App\Enums\StripeEventType;
use App\Repositories\Interfaces\StripeEventRepositoryInterface;
use App\Services\Saga\ConfirmPaymentService;
use App\Services\Saga\RecordPaymentFailureService;
use DateTimeImmutable;

final class HandleStripeWebhookService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway,
        private readonly StripeEventRepositoryInterface $events,
        private readonly ConfirmPaymentService $confirmPayment,
        private readonly RecordPaymentFailureService $recordFailure,
        private readonly RefundOrderService $refund,
    ) {}

    public function execute(StripeWebhookDto $data): void
    {
        $webhook = $this->gateway->parseWebhook($data);

        if ($this->events->isProcessed($webhook->eventId)) {
            return;
        }

        match (StripeEventType::tryFrom($webhook->type)) {
            StripeEventType::PaymentSucceeded => $this->succeeded($webhook),
            StripeEventType::PaymentFailed => $this->recordFailure->execute($webhook),
            null => null,
        };

        $this->events->markProcessed($webhook->eventId, $webhook->type);
    }

    private function succeeded(PaymentWebhookDto $webhook): void
    {
        $owedOrderId = $this->confirmPayment->execute($webhook->paymentIntentId, new DateTimeImmutable);

        if ($owedOrderId !== null) {
            $this->refund->execute($owedOrderId);
        }
    }
}
