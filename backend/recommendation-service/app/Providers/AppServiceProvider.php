<?php

declare(strict_types=1);

namespace App\Providers;

use App\Dto\Auth\TokenPayloadDto;
use App\Dto\Chat\ChatLimitsDto;
use App\Dto\Embedding\EmbeddingConfigDto;
use App\Dto\Llm\LlmConfigDto;
use App\Dto\Price\CatalogConfigDto;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Repositories\Eloquent\CatalogRepository;
use App\Repositories\Eloquent\ConversationRepository;
use App\Repositories\Eloquent\ProcessedEventRepository;
use App\Repositories\Eloquent\ProductDocumentRepository;
use App\Repositories\Interfaces\CatalogRepositoryInterface;
use App\Repositories\Interfaces\ConversationRepositoryInterface;
use App\Repositories\Interfaces\ProcessedEventRepositoryInterface;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use App\Repositories\Interfaces\TokenBlacklistRepositoryInterface;
use App\Repositories\Redis\TokenBlacklistRepository;
use App\Services\Auth\JwtDecoder;
use App\Services\Chat\AnswerComposer;
use App\Services\Chat\QueryInterpreter;
use App\Services\Config\RequiredSecretsGuard;
use App\Services\Embedding\EmbeddingClientInterface;
use App\Services\Embedding\TeiEmbeddingClient;
use App\Services\Indexing\EmbedPendingService;
use App\Services\Llm\DeepSeekLlmClient;
use App\Services\Llm\LlmClientInterface;
use App\Services\Messaging\AmqpMessageFactory;
use App\Services\Messaging\RabbitMqConfig;
use App\Services\Messaging\RetryConfig;
use App\Services\Messaging\RetryPublisher;
use App\Services\Messaging\RetryPublisherInterface;
use App\Services\Price\CatalogPriceHistoryClient;
use App\Services\Price\PriceHistoryClientInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerAuth();
        $this->registerRepositories();
        $this->registerMessaging();
        $this->registerAssistant();
        $this->registerPrompts();
    }

    public function boot(): void
    {
        RateLimiter::for('chat', static function (Request $request): Limit {
            $payload = $request->attributes->get('tokenPayload');

            return Limit::perMinute((int) config('recommendation.messages_per_minute'))
                ->by($payload instanceof TokenPayloadDto ? (string) $payload->userId : (string) $request->ip());
        });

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
        $this->app->bind(ProductDocumentRepositoryInterface::class, ProductDocumentRepository::class);
        $this->app->bind(CatalogRepositoryInterface::class, CatalogRepository::class);
        $this->app->bind(ConversationRepositoryInterface::class, ConversationRepository::class);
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

        $this->app->bind(RetryPublisherInterface::class, RetryPublisher::class);
    }

    private function registerPrompts(): void
    {
        $this->app->bind(
            QueryInterpreter::class,
            fn (): QueryInterpreter => new QueryInterpreter(
                $this->app->make(LlmClientInterface::class),
                $this->app->make(LoggerInterface::class),
                $this->prompt('query-interpreter'),
            ),
        );

        $this->app->bind(
            AnswerComposer::class,
            fn (): AnswerComposer => new AnswerComposer(
                $this->app->make(LlmClientInterface::class),
                $this->app->make(LoggerInterface::class),
                $this->prompt('answer-composer'),
            ),
        );
    }

    private function prompt(string $name): string
    {
        return $this->app->make(Filesystem::class)->get($this->app->resourcePath("prompts/{$name}.md"));
    }

    private function registerAssistant(): void
    {
        $this->app->singleton(
            ChatLimitsDto::class,
            static fn (): ChatLimitsDto => new ChatLimitsDto(
                (int) config('recommendation.history_limit'),
                (int) config('recommendation.idle_minutes'),
                (int) config('recommendation.max_hours'),
                (int) config('recommendation.candidates'),
                (float) config('recommendation.relevance_threshold'),
            ),
        );

        $this->app->singleton(
            LlmClientInterface::class,
            fn (): LlmClientInterface => new DeepSeekLlmClient(
                $this->app->make(Factory::class),
                new LlmConfigDto(
                    (string) config('llm.url'),
                    (string) config('llm.api_key'),
                    (string) config('llm.model'),
                    (string) config('llm.reasoning_effort'),
                    (int) config('llm.timeout_seconds'),
                    (array) config('llm.retry_delays_ms'),
                ),
            ),
        );

        $this->app->singleton(
            EmbeddingClientInterface::class,
            fn (): EmbeddingClientInterface => new TeiEmbeddingClient(
                $this->app->make(Factory::class),
                new EmbeddingConfigDto(
                    (string) config('embeddings.url'),
                    (int) config('embeddings.timeout_seconds'),
                    (int) config('embeddings.dimensions'),
                    (int) config('embeddings.batch_size'),
                ),
            ),
        );

        $this->app->singleton(
            PriceHistoryClientInterface::class,
            fn (): PriceHistoryClientInterface => new CatalogPriceHistoryClient(
                $this->app->make(Factory::class),
                new CatalogConfigDto(
                    (string) config('catalog.url'),
                    (int) config('catalog.timeout_seconds'),
                    (int) config('catalog.attempts'),
                    (int) config('catalog.retry_delay_ms'),
                ),
                $this->app->make(LoggerInterface::class),
            ),
        );

        $this->app->bind(
            EmbedPendingService::class,
            fn (): EmbedPendingService => new EmbedPendingService(
                $this->app->make(ProductDocumentRepositoryInterface::class),
                $this->app->make(EmbeddingClientInterface::class),
                (int) config('embeddings.batch_size'),
            ),
        );
    }
}
