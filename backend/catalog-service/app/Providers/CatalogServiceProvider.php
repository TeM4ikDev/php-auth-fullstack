<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Auth\TokenBlacklistInterface;
use App\Domain\Messaging\EventPublisherInterface;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Storage\MediaStorageInterface;
use App\Infrastructure\Auth\JwtDecoder;
use App\Infrastructure\Auth\RedisTokenBlacklist;
use App\Infrastructure\Messaging\AmqpEventPublisher;
use App\Infrastructure\Messaging\RabbitMqConfig;
use App\Infrastructure\Messaging\RabbitMqConnectionFactory;
use App\Infrastructure\Messaging\OutboxWriter;
use App\Infrastructure\Messaging\ProcessedEventGuard;
use App\Infrastructure\Messaging\RetryConfig;
use App\Infrastructure\Repository\CriteriaCompiler;
use App\Infrastructure\Repository\QueryBuilderCatalogRepository;
use App\Infrastructure\Storage\MediaStorage;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;

final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            JwtDecoder::class,
            static fn (): JwtDecoder => new JwtDecoder(
                (string) config('jwt.secret'),
                (string) config('jwt.algorithm'),
            ),
        );

        $this->app->singleton(
            TokenBlacklistInterface::class,
            static fn ($app): TokenBlacklistInterface => new RedisTokenBlacklist($app->make(RedisFactory::class)),
        );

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
            RabbitMqConnectionFactory::class,
            static fn ($app): RabbitMqConnectionFactory => new RabbitMqConnectionFactory($app->make(RabbitMqConfig::class)),
        );

        $this->app->singleton(
            EventPublisherInterface::class,
            static fn ($app): EventPublisherInterface => new AmqpEventPublisher(
                $app->make(RabbitMqConnectionFactory::class),
                $app->make(RabbitMqConfig::class),
            ),
        );

        $this->app->singleton(CriteriaCompiler::class, static fn (): CriteriaCompiler => new CriteriaCompiler());

        $this->app->singleton(
            CatalogRepositoryInterface::class,
            static fn ($app): CatalogRepositoryInterface => new QueryBuilderCatalogRepository(
                $app->make('db')->connection(),
                $app->make(CriteriaCompiler::class),
            ),
        );

        $this->app->singleton(
            OutboxWriter::class,
            static fn ($app): OutboxWriter => new OutboxWriter($app->make(CatalogRepositoryInterface::class)),
        );

        $this->app->singleton(
            MediaStorageInterface::class,
            static fn (): MediaStorageInterface => new MediaStorage(Storage::disk('media')),
        );

        $this->app->singleton(
            ProcessedEventGuard::class,
            static fn ($app): ProcessedEventGuard => new ProcessedEventGuard($app->make('db')->connection()),
        );
    }
}
