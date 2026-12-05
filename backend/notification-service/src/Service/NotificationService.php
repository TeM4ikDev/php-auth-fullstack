<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\CreateNotificationDto;

final class NotificationService implements NotificationSenderInterface
{
    public function __construct(private readonly MailerInterface $mailer)
    {
    }

    public function send(CreateNotificationDto $dto): void
    {
        [$subject, $body] = $this->renderEmail($dto);

        $this->mailer->send($dto->recipient, $subject, $body);
    }

    private function renderEmail(CreateNotificationDto $dto): array
    {
        return match ($dto->event) {
            'user.registered' => [
                'Welcome!',
                sprintf("Hi %s,\n\nYour account has been created successfully.", $dto->payload['name'] ?? 'there'),
            ],
            'order.confirmed' => ['Your order is confirmed', $this->confirmedBody($dto->payload)],
            'order.cancelled' => ['Your order was cancelled', $this->cancelledBody($dto->payload)],
            'order.shipped' => ['Your order is on its way', $this->shippedBody($dto->payload)],
            'order.completed' => ['Your order was delivered', $this->deliveredBody($dto->payload)],
            'order.payment_failed' => ['Your payment did not go through', $this->paymentFailedBody($dto->payload)],
            'order.refunded' => ['Your money was refunded', $this->refundedBody($dto->payload)],
            default => [$dto->event, json_encode($dto->payload, JSON_UNESCAPED_UNICODE)],
        };
    }

    private function confirmedBody(array $payload): string
    {
        $lines = array_map(
            fn (array $item): string => sprintf(
                '%s x %d: %s',
                $item['name'] ?? 'Product',
                $item['quantity'] ?? 0,
                $this->money(($item['priceMinor'] ?? 0) * ($item['quantity'] ?? 0), $payload),
            ),
            (array) ($payload['items'] ?? []),
        );

        return sprintf(
            "We received the payment for your order %s.\n\n%s\n\nTotal: %s",
            $payload['orderId'] ?? '',
            implode("\n", $lines),
            $this->money($payload['totalMinor'] ?? 0, $payload),
        );
    }

    private function cancelledBody(array $payload): string
    {
        $reason = match ($payload['reason'] ?? null) {
            'insufficient_stock' => 'Some items are out of stock.',
            'reservation_timeout' => 'We could not reserve the items in time.',
            'order_cancelled' => 'It was cancelled at your request.',
            default => 'It will not be processed.',
        };

        $money = ($payload['refund'] ?? false) === true
            ? sprintf('Your payment of %s will be refunded.', $this->money($payload['totalMinor'] ?? 0, $payload))
            : 'If a payment was taken, we will refund it.';

        return sprintf("Your order %s was cancelled. %s\n\n%s", $payload['orderId'] ?? '', $reason, $money);
    }

    private function shippedBody(array $payload): string
    {
        return sprintf(
            "Your order %s has been shipped.\n\nTracking number: %s",
            $payload['orderId'] ?? '',
            $payload['trackingNumber'] ?? 'not assigned',
        );
    }

    private function deliveredBody(array $payload): string
    {
        return sprintf("Your order %s has been delivered. Thank you for shopping with us!", $payload['orderId'] ?? '');
    }

    private function paymentFailedBody(array $payload): string
    {
        $reason = ($payload['reason'] ?? null) === 'payment_expired'
            ? 'The time to pay ran out.'
            : 'The payment was not completed.';

        return sprintf(
            "Your order %s was not paid. %s\n\nIf money was taken from your card, we refund it and send a separate message. You can place the order again.",
            $payload['orderId'] ?? '',
            $reason,
        );
    }

    private function refundedBody(array $payload): string
    {
        return sprintf(
            "We refunded %s for your order %s. Your bank may need a few days to show it.",
            $this->money($payload['totalMinor'] ?? 0, $payload),
            $payload['orderId'] ?? '',
        );
    }

    private function money(int $minor, array $payload): string
    {
        return number_format($minor / 100, 2, '.', ' ') . ' ' . strtoupper((string) ($payload['currency'] ?? ''));
    }
}
