<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Dto\Payment\PaymentIntentDto;
use App\Dto\Payment\PaymentIntentRequestDto;
use App\Dto\Payment\PaymentWebhookDto;
use App\Dto\Payment\StripeWebhookDto;
use App\Exceptions\InvalidWebhookSignatureException;
use DateTimeImmutable;
use Stripe\Charge;
use Stripe\Exception\InvalidRequestException;
use Stripe\PaymentIntent;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

final class StripePaymentGateway implements PaymentGatewayInterface
{
    private const ALREADY_REFUNDED = 'charge_already_refunded';

    public function __construct(
        private readonly StripeClient $client,
        private readonly string $webhookSecret,
    ) {}

    public function createIntent(PaymentIntentRequestDto $request): PaymentIntentDto
    {
        $intent = $this->client->paymentIntents->create(
            [
                'amount' => $request->amountMinor,
                'currency' => strtolower($request->currency),
                'metadata' => ['orderId' => $request->orderId],
                'automatic_payment_methods' => ['enabled' => true, 'allow_redirects' => 'never'],
            ],
            ['idempotency_key' => 'order-'.$request->orderId],
        );

        return new PaymentIntentDto($intent->id, (string) $intent->client_secret);
    }

    public function cancelIntent(string $paymentIntentId): void
    {
        $this->client->paymentIntents->cancel($paymentIntentId);
    }

    public function succeededAt(string $paymentIntentId): ?DateTimeImmutable
    {
        $intent = $this->client->paymentIntents->retrieve($paymentIntentId, ['expand' => ['latest_charge']]);

        if ($intent->status !== PaymentIntent::STATUS_SUCCEEDED) {
            return null;
        }

        $charge = $intent->latest_charge;

        return $charge instanceof Charge ? (new DateTimeImmutable)->setTimestamp($charge->created) : new DateTimeImmutable;
    }

    public function refund(string $paymentIntentId): void
    {
        try {
            $this->client->refunds->create(
                ['payment_intent' => $paymentIntentId],
                ['idempotency_key' => 'refund-'.$paymentIntentId],
            );
        } catch (InvalidRequestException $e) {
            if ($e->getStripeCode() !== self::ALREADY_REFUNDED) {
                throw $e;
            }
        }
    }

    public function parseWebhook(StripeWebhookDto $webhook): PaymentWebhookDto
    {
        try {
            $event = Webhook::constructEvent($webhook->payload, $webhook->signature, $this->webhookSecret)->toArray();
        } catch (SignatureVerificationException|UnexpectedValueException) {
            throw new InvalidWebhookSignatureException;
        }

        $object = (array) ($event['data']['object'] ?? []);

        return new PaymentWebhookDto(
            (string) $event['id'],
            (string) $event['type'],
            (string) ($object['id'] ?? ''),
            isset($object['last_payment_error']['message']) ? (string) $object['last_payment_error']['message'] : null,
            isset($event['created']) ? (new DateTimeImmutable)->setTimestamp((int) $event['created']) : new DateTimeImmutable,
        );
    }
}
