<?php

declare(strict_types=1);

namespace App\Providers;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Repositories\Eloquent\OrderHistoryRepository;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\OutboxRepository;
use App\Repositories\Eloquent\ProcessedEventRepository;
use App\Repositories\Eloquent\ProductSnapshotRepository;
use App\Repositories\Eloquent\StoreSnapshotRepository;
use App\Repositories\Eloquent\StripeEventRepository;
use App\Repositories\Interfaces\IdempotencyKeyRepositoryInterface;
use App\Repositories\Interfaces\OrderHistoryRepositoryInterface;
use App\Repositories\Interfaces\OrderRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Repositories\Interfaces\ProductSnapshotRepositoryInterface;
use App\Repositories\Interfaces\StoreSnapshotRepositoryInterface;
use App\Repositories\Interfaces\StripeEventRepositoryInterface;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use App\Repositories\Redis\IdempotencyKeyRepository;
use App\Repositories\Redis\TokenBlacklistRepository;
use App\Services\Auth\JwtDecoder;
use App\Services\Config\DemoDeliveryConfig;
use App\Services\Config\OrderConfig;
use App\Services\Config\RequiredSecretsGuard;
use App\Services\Messaging\AmqpEventPublisher;
use App\Services\Messaging\AmqpMessageFactory;
use App\Services\Messaging\EventPublisherInterface;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RetryConfig;
use App\Services\Messaging\RetryPublisher;
use App\Services\Messaging\RetryPublisherInterface;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Payment\StripePaymentGateway;
use Illuminate\Support\ServiceProvider;
use Stripe\StripeClient;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerAuth();
        $this->registerRepositories();
        $this->registerMessaging();
        $this->registerOrders();
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            $this->app->make(RequiredSecretsGuard::class)->assertConfigured();
        }
    }

    private function registerAuth(): void
    {
        $this->app->singleton(
            JwtDecoder::class,
            static fn (): JwtDecoder => new JwtDecoder((string) config('jwt.secret'), (string) config('jwt.algorithm')),
        );
        $this->app->bind(TokenBlacklistRepositoryInterface::class, TokenBlacklistRepository::class);
    }

    private function registerRepositories(): void
    {
        $this->app->bind(TransactionManagerInterface::class, EloquentTransactionManager::class);
        $this->app->bind(OrderRepositoryInterface::class, OrderRepository::class);
        $this->app->bind(OrderHistoryRepositoryInterface::class, OrderHistoryRepository::class);
        $this->app->bind(ProductSnapshotRepositoryInterface::class, ProductSnapshotRepository::class);
        $this->app->bind(StoreSnapshotRepositoryInterface::class, StoreSnapshotRepository::class);
        $this->app->bind(OutboxRepositoryInterface::class, OutboxRepository::class);
        $this->app->bind(ProcessedEventRepositoryInterface::class, ProcessedEventRepository::class);
        $this->app->bind(StripeEventRepositoryInterface::class, StripeEventRepository::class);
        $this->app->bind(IdempotencyKeyRepositoryInterface::class, IdempotencyKeyRepository::class);
    }

    private function registerMessaging(): void
    {
        $this->app->singleton(
            RabbitMqConfig::class,
            static fn (): RabbitMqConfig => new RabbitMqConfig(
                (string) config('rabbitmq.host'),
                (int) config('rabbitmq.port'),
                (string) config('rabbitmq.user'),
                (string) config('rabbitmq.password'),
                (string) config('rabbitmq.exchange'),
                (string) config('rabbitmq.queue'),
                (string) config('rabbitmq.retry_exchange'),
                (string) config('rabbitmq.requeue_exchange'),
                (string) config('rabbitmq.dlx_exchange'),
                (string) config('rabbitmq.dlq_queue'),
            ),
        );

        $this->app->singleton(
            RetryConfig::class,
            static fn (): RetryConfig => new RetryConfig(
                (int) config('rabbitmq.retry_max_attempts'),
                (array) config('rabbitmq.retry_delays_ms'),
            ),
        );

        $this->app->singleton(
            AmqpMessageFactory::class,
            static fn (): AmqpMessageFactory => new AmqpMessageFactory((array) config('rabbitmq.message_properties')),
        );

        $this->app->singleton(EventPublisherInterface::class, AmqpEventPublisher::class);
        $this->app->bind(RetryPublisherInterface::class, RetryPublisher::class);
    }

    private function registerOrders(): void
    {
        $this->app->singleton(
            OrderConfig::class,
            static fn (): OrderConfig => new OrderConfig(
                (int) config('order.payment_margin_seconds'),
                (int) config('order.reservation_timeout_minutes'),
            ),
        );

        $this->app->singleton(
            DemoDeliveryConfig::class,
            static fn (): DemoDeliveryConfig => new DemoDeliveryConfig(
                (bool) config('order.demo_delivery'),
                (int) config('order.demo_stage_seconds'),
            ),
        );

        $this->app->singleton(
            PaymentGatewayInterface::class,
            static fn (): PaymentGatewayInterface => new StripePaymentGateway(
                new StripeClient(['api_key' => (string) config('stripe.secret') === '' ? null : (string) config('stripe.secret')]),
                (string) config('stripe.webhook_secret'),
            ),
        );
    }
}
