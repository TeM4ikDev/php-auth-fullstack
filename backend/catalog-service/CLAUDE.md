# catalog-service (Laravel 12)

The `app/` layout follows the reference repo. Put new files where this tree says.

```
app/
├── Console/Commands/      ConsumeCommand (decode envelope → dispatch event), OutboxRelayCommand, ReleaseExpiredCommand,
│                          RepublishCatalogCommand (stores, categories, products and stock, to fill a new consumer's copy)
├── Dto/<Entity>/          XxxDto (input, toArray() → snake_case), XxxFiltersDto, XxxResponseDto::fromModel()
│   └── Auth/              JwtClaimsDto → TokenPayloadDto, CatalogActorDto
├── Enums/ Models/
├── Events/                one class per consumed event type (OrderCreatedEvent, OrderPaidEvent, StockReleaseRequestedEvent)
├── Exceptions/            base classes by status: 401 AuthenticationFailed, 403 AccessDenied, 404 EntityNotFound, 409 EntityConflict, 422 BusinessRule
├── Http/
│   ├── Controllers/Api/<Entities>/[Public/]   one invokable controller per action
│   ├── Middleware/
│   ├── Requests/<Entity>/                     FormRequest with rules() + toDto(); admin ones extend StoreScopedRequest
│   └── Resources/<Entity>/                    JsonResource over a ResponseDto, camelCase keys
├── Infrastructure/{Interfaces,Persistence}/   TransactionManager only
├── Listeners/             idempotency check by eventId + one service call
├── Providers/AppServiceProvider.php           all interface bindings and external clients
├── Repositories/{Interfaces,Eloquent,Redis}/
└── Services/<Area>/       one action per class, execute(Dto)
    ├── Auth/              JwtDecoder, ResolveCatalogActorService, GrantSuperadminService
    └── Messaging/         publisher, retry publisher, topology, consumed message handler, outbox relay
```

Scheduled commands (`routes/console.php`) run in the `catalog-scheduler` service (`schedule:work`).
The scheduler, worker and relay load code at start: restart them after changes.

## Rules from the mentor's review

- Eloquent models and `DB::` are used only inside `Repositories/Eloquent`. Commands, middleware, listeners
  and outbox writes go through a repository too (`OutboxRepositoryInterface::record(OutboxEventDto)`).
- Transactions go through `TransactionManagerInterface`, never `DB::transaction` outside the repository layer.
- Controllers call `$request->toDto()` and pass the DTO on. No `$request->input()`, `(int) $request->attributes->get('storeId')`
  or `boolean()` calls in controllers.
- Admin `storeId` is authorized by `ResolveStoreScope`. Read it only with `StoreScopedRequest::storeId()`,
  never from the request body, and carry it in the DTO.
- Don't inject `Request` into a controller that doesn't read it. Route params are typed arguments.
- Cache, "not found" fallbacks and multi-repository logic live in services. Cache goes through
  `Services/Cache/CatalogCache`; every write that changes public data flushes it.
  A missing entity throws a domain exception (`ProductNotFoundException`), not `abort(404)`.
- Public endpoints that take `storeId` call `PublicStoreGuard::assertVisible()` first.
- An `order.paid` that arrives after the reservation expired still takes the goods if they are available, otherwise
  catalog publishes `stock.commit_failed`.
- Reservations go `reserved` → `committed` (`order.paid`) | `released` | `expired`; `stock.return_requested` (a paid
  order cancelled before shipping) makes committed ones `returned` and puts the quantity back. Inside a listener's transaction,
  flush caches with `TransactionManagerInterface::afterCommit()`.
- Every price is recorded in `product_price_histories`: on create and on an update that changes it, in the same
  transaction. `GET /api/catalog/products/{idOrSlug}/price-history?storeId=&days=` is public and returns the change
  points of the window, starting with the price that was valid at its start. `DemoPriceHistorySeeder` fills a year of
  demo history for products that have only the first point.
- Admins read the history of any product (`GET catalog/admin/products/{id}/price-history`) and change a price with
  `PUT catalog/admin/products/{id}/price`, which writes the history point and `product.updated` like a full update.
  `PATCH` and `DELETE catalog/admin/products/{id}/price-history/{pointId}` correct or remove a record. Touching the
  newest record also moves the product price (and publishes `product.updated`); the last remaining record cannot be deleted.
- Storefront search, facets and price filters live in search-service. The public product list only filters by category.
  Admin search (`search`) matches the name, the SKU and, for digits only, the product ID.
- Everything search-service indexes is published: `product.*` (image changes included), `stock.changed`, `category.*`,
  `store.updated`.
- A release is remembered in `released_orders`, so an `order.created` that arrives later reserves nothing.
  The reservation lifetime comes from `config/catalog.php`.
- `PATCH` keeps a field that was not sent; an explicit `null` clears it. The DTO records which one happened.
- `S3Client`, `AMQPMessage` defaults and other SDK clients are built in `AppServiceProvider` from `config/*`
  and injected. Product images go through `Services/Media/ProductImageStorage` (the `media` disk).
- The S3 bucket is created outside the application (in the storage itself, or by `initialBuckets` for local s3mock).
  No bucket-init commands.
- Demo data comes from `database/factories` + `database/seeders` (`php artisan db:seed`), not custom commands.
- Omit `$table` when the table name is the Laravel default. `Stock` (`stock`) and `CategoryClosure`
  (`category_closure`) keep it because the tables are not renamed.
- Split large methods with many `if` branches. Use one filter class per criterion applied via
  `Illuminate\Pipeline\Pipeline` (product list filters), or small private methods.
- No static helper classes. Use focused injected classes, one validator per rule
  (`Services/Product/AttributeValues`).

## Checks

`composer stan | lint:check | deptrac` in the same image as the tests:

```powershell
docker run --rm -v "${PWD}:/app" -w /app nordshelf-catalog composer stan
```

Formatting is Pint only (`preset: laravel`). Don't add PHP CS Fixer here: the two undo each other's changes.

## Tests

Run from `backend/catalog-service` in PowerShell, using the `nordshelf-catalog` image with the local `vendor/`.
Feature and Integration use their own database, `catalog_test`, and migrate it themselves. It is created on a fresh
Postgres data dir; on an existing one create it once from the repo root:

```powershell
docker compose exec postgres sh -c 'createdb -U "$POSTGRES_USER" -O catalog catalog_test'
```

```powershell
# Unit: no infrastructure
docker run --rm -v "${PWD}:/app" -w /app nordshelf-catalog php vendor/bin/phpunit --testsuite Unit
# Feature (Postgres) / Integration (Postgres, Redis, RabbitMQ, S3): add --testsuite Feature|Integration or omit for all
docker run --rm -v "${PWD}:/app" -w /app --network nordshelf_network2 -e TEST_DB_HOST=postgres -e TEST_DB_PORT=5432 -e TEST_DB_PASSWORD=<CATALOG_DB_PASSWORD> -e TEST_REDIS_HOST=redis -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_MINIO_ENDPOINT=http://minio:9090 nordshelf-catalog php vendor/bin/phpunit --testsuite Feature
```
