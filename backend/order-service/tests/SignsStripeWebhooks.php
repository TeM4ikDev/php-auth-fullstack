<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Testing\TestResponse;

trait SignsStripeWebhooks
{
    protected function webhookBody(string $eventId, string $type, string $objectId): string
    {
        return json_encode(
            ['id' => $eventId, 'object' => 'event', 'type' => $type, 'data' => ['object' => ['id' => $objectId]]],
            JSON_THROW_ON_ERROR,
        );
    }

    protected function sendWebhook(string $body, string $secret): TestResponse
    {
        $moment = time();
        $signature = "t={$moment},v1=".hash_hmac('sha256', "{$moment}.{$body}", $secret);

        return $this->call('POST', '/webhooks/stripe', server: [
            'HTTP_STRIPE_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);
    }
}
