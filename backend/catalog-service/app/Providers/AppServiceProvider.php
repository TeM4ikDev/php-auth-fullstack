<?php

declare(strict_types=1);

namespace App\Providers;

use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Repositories\Eloquent\AttributeRepository;
use App\Repositories\Eloquent\CategoryRepository;
use App\Repositories\Eloquent\OutboxRepository;
use App\Repositories\Eloquent\PriceHistoryRepository;
use App\Repositories\Eloquent\ProcessedEventRepository;
use App\Repositories\Eloquent\ProductFacetRepository;
use App\Repositories\Eloquent\ProductImageRepository;
use App\Repositories\Eloquent\ProductRepository;
use App\Repositories\Eloquent\StockRepository;
use App\Repositories\Eloquent\StoreRepository;
use App\Repositories\Eloquent\StoreUserRepository;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\PriceHistoryRepositoryInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Repositories\Interfaces\ProductFacetRepositoryInterface;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\ProductRepositoryInterface;
use App\Repositories\Interfaces\StockRepositoryInterface;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use App\Repositories\Interfaces\StoreUserRepositoryInterface;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use App\Repositories\Redis\TokenBlacklistRepository;
use App\Services\Auth\JwtDecoder;
use App\Services\Config\RequiredSecretsGuard;
use App\Services\Messaging\AmqpEventPublisher;
use App\Services\Messaging\AmqpMessageFactory;
use App\Services\Media\ProductImageStorage;
use App\Services\Media\ProductImageStorageInterface;
use App\Services\Messaging\EventPublisherInterface;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RetryConfig;
use App\Services\Messaging\RetryPublisher;
use App\Services\Messaging\RetryPublisherInterface;
use App\Services\Product\AttributeValues\AttributeValueResolver;
use App\Services\Product\AttributeValues\BooleanValueValidator;
use App\Services\Product\AttributeValues\NumberValueValidator;
use App\Services\Product\AttributeValues\OptionValueValidator;
use App\Services\Product\AttributeValues\TextValueValidator;
use App\Services\Stock\ReservationConfig;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerAuth();
        $this->registerRepositories();
        $this->registerMessaging();
        $this->registerAttributeValidation();
        $this->registerStock();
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
        $this->app->bind(ProductImageStorageInterface::class, ProductImageStorage::class);
        $this->app->bind(StoreRepositoryInterface::class, StoreRepository::class);
        $this->app->bind(StoreUserRepositoryInterface::class, StoreUserRepository::class);
        $this->app->bind(AttributeRepositoryInterface::class, AttributeRepository::class);
        $this->app->bind(CategoryRepositoryInterface::class, CategoryRepository::class);
        $this->app->bind(ProductRepositoryInterface::class, ProductRepository::class);
        $this->app->bind(ProductImageRepositoryInterface::class, ProductImageRepository::class);
        $this->app->bind(ProductFacetRepositoryInterface::class, ProductFacetRepository::class);
        $this->app->bind(StockRepositoryInterface::class, StockRepository::class);
        $this->app->bind(OutboxRepositoryInterface::class, OutboxRepository::class);
        $this->app->bind(PriceHistoryRepositoryInterface::class, PriceHistoryRepository::class);
        $this->app->bind(ProcessedEventRepositoryInterface::class, ProcessedEventRepository::class);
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

    private function registerStock(): void
    {
        $this->app->singleton(
            ReservationConfig::class,
            static fn (): ReservationConfig => new ReservationConfig((int) config('catalog.reservation_ttl_minutes')),
        );
    }

    private function registerAttributeValidation(): void
    {
        $this->app->singleton(
            AttributeValueResolver::class,
            static fn (): AttributeValueResolver => new AttributeValueResolver([
                new TextValueValidator,
                new NumberValueValidator,
                new BooleanValueValidator,
                new OptionValueValidator,
            ]),
        );
    }
}
