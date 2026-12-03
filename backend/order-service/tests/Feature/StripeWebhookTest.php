<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Repositories\Interfaces\StripeEventRepositoryInterface;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\SignsStripeWebhooks;
use Tests\TestCase;

final class StripeWebhookTest extends TestCase
{
    use SignsStripeWebhooks;

    #[Test]
    public function a_webhook_with_a_wrong_signature_is_refused(): void
    {
        $this->mock(StripeEventRepositoryInterface::class, static function (MockInterface $mock): void {
            $mock->shouldNotReceive('isProcessed', 'markProcessed');
        });

        $this->sendWebhook($this->webhookBody('evt_1', 'payment_intent.succeeded', 'pi_1'), 'whsec_somebody_else')
            ->assertStatus(400)
            ->assertJsonStructure(['error']);
    }

    #[Test]
    public function an_already_processed_event_is_acknowledged_and_ignored(): void
    {
        $this->mock(StripeEventRepositoryInterface::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('isProcessed')->once()->with('evt_1')->andReturnTrue();
            $mock->shouldNotReceive('markProcessed');
        });

        $this->sendWebhook($this->webhookBody('evt_1', 'payment_intent.succeeded', 'pi_1'), (string) config('stripe.webhook_secret'))
            ->assertOk();
    }

    #[Test]
    public function an_event_of_another_type_is_only_recorded(): void
    {
        $this->mock(StripeEventRepositoryInterface::class, static function (MockInterface $mock): void {
            $mock->shouldReceive('isProcessed')->andReturnFalse();
            $mock->shouldReceive('markProcessed')->once()->with('evt_2', 'charge.updated');
        });

        $this->sendWebhook($this->webhookBody('evt_2', 'charge.updated', 'ch_1'), (string) config('stripe.webhook_secret'))
            ->assertOk();
    }
}
