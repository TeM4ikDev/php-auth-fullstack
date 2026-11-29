# notification-service (plain PHP 8.5)

Same skeleton as auth-service: `Kernel`, `Container` (autowiring + `config/services.php`), `Router`,
immutable `Http/Request`, `Http/ResponseFactory` and a single `Http/ExceptionHandler`. Namespace `App\` → `src/`.
Two entry points:

- `public/index.php`: REST API for notification history (`/api/notifications`, admin/analyst only).
- `consume.php`: RabbitMQ consumer (`notification-worker` container) → `Messaging/EventConsumer`.

## Where things live

- `src/EventHandler/`: one `*Handler implements EventHandlerInterface::handle(IncomingEventDto)` per event type,
  and `EventDispatcher`, which routes by type and catches failures. The type → handler map is in
  `config/services.php`.
- `src/Messaging/`: consumer, `RetryTopology` (retry queues + DLQ), `AmqpRetryPublisher`, connection factory.
- `src/Service/`: `NotificationService` / `NotificationProcessor` (create + send), `RetryPolicy`,
  `NotificationQueryService` (API reads), `NotificationReplayService`.
- `src/Repository/`: `Mongo*Repository` behind interfaces (`NotificationRepositoryInterface`,
  `ProcessedEventRepositoryInterface`), `RedisTokenBlacklistRepository`.
- Exceptions go in `Service/Exception/`, `Request/Exception/`, `Dto/Exception/` and `Http/Exception/`. Domain
  exceptions carry no HTTP status; add them to `ExceptionHandler::DOMAIN_STATUSES`.

## Consumer rules

- Accept the envelope `{eventId, type, occurredAt, version, payload}`. `type` selects the handler.
  After a dead-letter hop the original routing key is lost, so the `x-event` header carries it.
- Idempotency:
  - `ProcessedEventRepositoryInterface::isProcessed($eventId)` runs before handling.
  - `markProcessed()` runs only after a successful send. If it ran earlier, a failed attempt would never be redelivered.
  - Retry-chain messages are deduplicated by `x-notification-id`.
- A handler failure must not escape the consume loop. Record the failed status in Mongo, schedule a retry via
  `RetryPolicy` + `AmqpRetryPublisher` (`x-attempt`), and send exhausted messages to the DLQ. Ack only after that.
- Unknown event types are acked and ignored, never requeued forever.
- Handlers read the payload through `EventPayloadDto`. An invalid payload goes straight to the DLQ; any other
  failure is retried with `x-attempt`, `x-notification-id` and `x-event-id` preserved.

## Mongo

- Collections are accessed only in `Mongo*Repository`. Map documents to DTOs there; `BSONDocument` never leaves it.
- Store dates as `UTCDateTime` and expose them as ISO-8601 strings in resources.
- Config comes from `MongoConfig` (`MongoConfigFactory` reads env). Tests use `TEST_MONGO_URI`.
