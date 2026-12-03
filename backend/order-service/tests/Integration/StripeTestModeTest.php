<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Dto\Payment\PaymentIntentRequestDto;
use App\Services\Payment\PaymentGatewayInterface;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class StripeTestModeTest extends TestCase
{
    private const TEST_KEY_PREFIX = 'sk_test_';

    protected function setUp(): void
    {
        $key = (string) getenv('TEST_STRIPE_SECRET_KEY');

        if (! str_starts_with($key, self::TEST_KEY_PREFIX)) {
            self::markTestSkipped('Set TEST_STRIPE_SECRET_KEY to a Stripe test key to talk to Stripe.');
        }

        parent::setUp();

        config()->set('stripe.secret', $key);
    }

    #[Test]
    public function an_intent_is_created_once_per_order_and_can_be_cancelled(): void
    {
        $gateway = $this->app->make(PaymentGatewayInterface::class);
        $request = new PaymentIntentRequestDto((string) Str::uuid(), 2500, 'USD');

        $first = $gateway->createIntent($request);
        $second = $gateway->createIntent($request);

        self::assertStringStartsWith('pi_', $first->id);
        self::assertSame($first->id, $second->id);
        self::assertNotSame('', $first->clientSecret);

        $gateway->cancelIntent($first->id);
    }
}
