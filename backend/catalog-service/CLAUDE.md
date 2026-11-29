# catalog-service (Laravel 12)

Target `app/` layout, following the reference repo. The owner migrates code that doesn't match yet;
don't move it automatically. `app/Auth/` and `app/Messaging/` are being retired, so don't add files there.

```
app/
├── Console/Commands/      ConsumeCommand (decode envelope → dispatch event), OutboxRelayCommand, ReleaseExpiredCommand
├── Dto/<Entity>/          XxxDto (input, toArray() → snake_case), XxxFiltersDto, XxxResponseDto::fromModel()
│   └── Auth/              TokenPayloadDto (built from a claims DTO, not an array)
├── Enums/ Models/
├── Events/                one class per consumed event type (OrderCreatedEvent, StockReleaseRequestedEvent)
├── Exceptions/            domain exceptions, mapped to HTTP in bootstrap/app.php
├── Http/
│   ├── Controllers/Api/<Entities>/[Public/]   one invokable controller per action
│   ├── Middleware/
│   ├── Requests/<Entity>/                     FormRequest with rules() + toDto()
│   └── Resources/<Entity>/                    JsonResource over a ResponseDto, camelCase keys
├── Infrastructure/{Interfaces,Persistence}/   TransactionManager only
├── Listeners/             idempotency check by eventId + one service call
├── Providers/AppServiceProvider.php           all interface bindings and external clients
├── Repositories/{Interfaces,Eloquent,Redis}/
└── Services/<Area>/       one action per class, execute(Dto)
    ├── Auth/              JwtDecoder
    └── Messaging/         publisher, retry publisher, topology, connection factory
```

## Rules from the mentor's review

- Eloquent models and `DB::` are used only inside `Repositories/Eloquent`. This includes commands,
  middleware, listeners and outbox writes: `OutboxEvent::record(...)` becomes `OutboxRepositoryInterface::record(OutboxEventDto)`.
- Transactions go through `TransactionManagerInterface`, never `DB::transaction` outside the repository layer.
- Controllers call `$request->toDto()` and pass the DTO on. No `$request->input()`, `(int) $request->attributes->get('storeId')`
  or `boolean()` calls in controllers.
- `storeId` is validated by the FormRequest and carried in its DTO.
- Don't inject `Request` into a controller that doesn't read it. Route params are typed arguments.
- Cache (`Cache::tags()->remember()`), "not found" fallbacks and multi-repository logic live in services.
  A missing entity throws a domain exception (`ProductNotFoundException`), not `abort(404)`.
- `S3Client`, `AMQPMessage` defaults and other SDK clients are built in `AppServiceProvider` from `config/*`
  and injected. Storage is accessed through the configured `media` disk.
- The S3 bucket is created outside the application (in the storage itself, or by `initialBuckets` for local s3mock).
  No bucket-init commands.
- Demo data comes from `database/factories` + `database/seeders` (`php artisan db:seed`), not custom commands.
- Omit `$table` when the table name is the Laravel default. `Stock` (`stock`) and `CategoryClosure`
  (`category_closure`) keep it because the tables are not renamed.
- Split large methods with many `if` branches. Use one filter class per criterion applied via
  `Illuminate\Pipeline\Pipeline` (product list filters), or small private methods.
- No static helper classes (`StockMath`, `ClosurePathCalculator`, `AttributeValueValidator`).
  Use focused injected classes, one validator per rule.

## Checks

`composer stan | cs:check | lint:check | deptrac` in the same image as the tests:

```powershell
docker run --rm -v "${PWD}:/app" -w /app php-auth-fullstack-catalog composer stan
```

`lint:check` is Pint (`preset: laravel`), `cs:check` is PHP CS Fixer with the reference repo's rules. The two
undo each other (`!$x` / `! $x`, `new Foo()` / `new Foo`, empty bodies), so don't run both fixers over the same code.

## Tests

Run from `backend/catalog-service` in PowerShell, using the `php-auth-fullstack-catalog` image with the local `vendor/`.
Test DB defaults are `catalog/catalog/catalog`, the same DB as dev, so leftover dev data can break Feature tests.

```powershell
# Unit: no infrastructure
docker run --rm -v "${PWD}:/app" -w /app php-auth-fullstack-catalog php vendor/bin/phpunit --testsuite Unit
# Feature (Postgres) / Integration (Postgres, Redis, RabbitMQ, S3): add --testsuite Feature|Integration or omit for all
docker run --rm -v "${PWD}:/app" -w /app --network php-auth-fullstack_network2 -e TEST_DB_HOST=postgres -e TEST_DB_PORT=5432 -e TEST_DB_PASSWORD=<CATALOG_DB_PASSWORD> -e TEST_REDIS_HOST=redis -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_MINIO_ENDPOINT=http://minio:9090 php-auth-fullstack-catalog php vendor/bin/phpunit --testsuite Feature
```
