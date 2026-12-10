<?php

declare(strict_types=1);

namespace App\Providers;

use App\Dto\ClickHouse\ClickHouseConfigDto;
use App\Infrastructure\ClickHouse\ClickHouseClient;
use App\Repositories\ClickHouse\OrderEventRepository;
use App\Repositories\ClickHouse\ProductRepository;
use App\Repositories\ClickHouse\RegistrationRepository;
use App\Repositories\ClickHouse\SchemaRepository;
use App\Repositories\ClickHouse\SearchQueryRepository;
use App\Repositories\Interfaces\OrderEventRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\RegistrationRepositoryInterface;
use App\Repositories\Interfaces\SchemaRepositoryInterface;
use App\Repositories\Interfaces\SearchQueryRepositoryInterface;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use App\Repositories\Redis\TokenBlacklistRepository;
use App\Services\Auth\JwtDecoder;
use App\Services\Config\RequiredSecretsGuard;
use App\Services\Messaging\AmqpMessageFactory;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RetryConfig;
use App\Services\Messaging\RetryPublisher;
use App\Services\Messaging\RetryPublisherInterface;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerAuth();
        $this->registerStore();
        $this->registerMessaging();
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

    private function registerStore(): void
    {
        $this->app->singleton(
            ClickHouseClient::class,
            fn (): ClickHouseClient => new ClickHouseClient(
                $this->app->make(Factory::class),
                new ClickHouseConfigDto(
                    (string) config('clickhouse.url'),
                    (string) config('clickhouse.database'),
                    (string) config('clickhouse.user'),
                    (string) config('clickhouse.password'),
                    (int) config('clickhouse.timeout_seconds'),
                ),
            ),
        );

        $this->app->bind(SchemaRepositoryInterface::class, SchemaRepository::class);
        $this->app->bind(RegistrationRepositoryInterface::class, RegistrationRepository::class);
        $this->app->bind(OrderEventRepositoryInterface::class, OrderEventRepository::class);
        $this->app->bind(SearchQueryRepositoryInterface::class, SearchQueryRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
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

        $this->app->bind(RetryPublisherInterface::class, RetryPublisher::class);
    }
}
