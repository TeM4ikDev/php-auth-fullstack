# AGENTS.md

Rules for every part of this repo. Each part has its own `CLAUDE.md` with local specifics.
The PHP code is written by the owner; agents explain and review it rather than generate it.
Frontend code may be written by agents.

## No comments

Write no comments in code, in any language (PHP, TypeScript, CSS, compose/Docker/nginx/shell), docblocks
included. Only tool directives stay: shebang, `eslint-disable`, `/// <reference>`. If PHPStan needs a type,
narrow it in code (`assert($x instanceof Foo)`), not with a docblock.

## Project map

- `backend/auth-service`: plain PHP 8.5, own Kernel/Container/Router, PDO Postgres, Redis sessions/tokens, JWT issuer, outbox → RabbitMQ.
- `backend/notification-service`: plain PHP 8.5, same skeleton, RabbitMQ consumer (retry + DLQ), MongoDB history, mail via Mailhog.
- `backend/catalog-service`: Laravel 12, Postgres DB `catalog`, Redis cache, S3-compatible storage, RabbitMQ consumer + outbox relay.
- `backend/order-service`: Laravel 12, Postgres DB `orders`, Redis idempotency keys, RabbitMQ saga + outbox relay, Stripe test mode, HTTPS only.
- `backend/search-service`: Go, OpenSearch, RabbitMQ indexer, public search with facets, HTTPS only.
- `backend/analytics-service`: Laravel 12, ClickHouse, RabbitMQ consumer, reports for analysts, HTTPS only.
- `backend/recommendation-service`: Laravel 12, Postgres + pgvector, local embedding model, DeepSeek chat assistant, HTTPS only.
- `client/`: storefront, React 19 + Vite + TypeScript + MobX.
- `admin-panel/`: admin UI, Refine + Ant Design.
- `compose.yaml`: the whole stack. There is no API gateway; nginx/Vite proxies route by path prefix.

## General PHP

- `declare(strict_types=1);` in every file.
- Type every property, parameter and return. Use `readonly` for anything immutable after construction.
- Classes are `final` by default; open a class for inheritance only on purpose.
- No static state or static helper classes (`StockMath::available()` → an injected class or a DTO method).
  Static named constructors on DTOs and value objects (`fromModel`, `fromArray`) are fine.
- No global state: config, connections and clients come from the container.
- All text in code is English: identifiers, messages, exception texts, command descriptions.
- No magic literals: use enums, class constants or config (`'USER'` → `UserRole::User`).
- Always use braces; prefer guard clauses to nested `if/else`.
- PSR-12 formatting, PSR-4 autoloading.
- Tests mock interfaces, not final classes. A dependency that has to be mocked needs an interface.

## Layers

- Flow: controller → service → repository. No layer is skipped in the other direction, and none reaches upward.
- Dependencies come only through the constructor. No `new` of collaborators inside classes, no
  `?Type $x = null` with a lazy fallback.
- Database access only in repositories. This covers commands, middleware, event handlers, listeners
  and outbox writes too.
- Repositories do persistence only. Business checks ("code already taken", "not enough stock") live in services.
- Repositories return DTOs, never models or raw arrays.
- More than 3 parameters → a DTO.
- Pass DTOs between layers, not associative arrays (decoded JWT claims, event payloads and filters included).
- Laravel events (`app/Events`) are the exception: they carry plain values (`int`, `string`, `bool`, arrays of
  scalars), never DTOs, whatever the number of parameters. The listener builds the DTO it needs.
- Controllers are thin: request → DTO → one service/repository call → resource.
- Anything with logic (caching, fallbacks, multi-step checks) goes into a service.

```php
public function __invoke(AssignAttributeRequest $request): JsonResponse
{
    $this->service->execute($request->toDto());

    return response()->json(status: 204);
}
```

## Architecture style

- Laravel services follow the standard Laravel `app/` tree, as in the mentor's reference repo
  (FenixITD/smartbook-final). Do not use `Application/`, `Domain/` or `Infrastructure/` layering.
- The only exception is `app/Infrastructure/`, which holds `TransactionManagerInterface` and its Eloquent
  implementation and the client classes that connect to an external system (`ClickHouseClient`). A client never
  lives in `Repositories/`.
- DDD layers are acceptable only in Symfony projects.
- The plain-PHP services keep their flat `src/<Role>/` layout (Controller, Service, Repository, Request, Resource, Dto).

## Errors

- Throw domain exceptions (`EmailAlreadyTakenException`, `ProductNotFoundException`).
  - Services and repositories never pick HTTP codes.
  - No `abort()` anywhere, middleware included.
- Map exceptions to HTTP in one place: the `ExceptionHandler` in plain PHP, `bootstrap/app.php` in Laravel.
  No try/catch in controllers.
- Response contract:
  - Errors: `{"error": "message"}`.
  - Validation errors: `{"error": "message", "errors": {"field": ["..."]}}`.
- Never use the `@` operator. Handle the failure explicitly or let it throw.
- Consumers catch handler failures so the message goes to retry or DLQ. A failed handler must not crash
  the worker loop or ack silently.

## Security

- Secrets come only from env. If a required one (`JWT_SECRET`, DB passwords) is missing, fail at boot.
  No fallback values.
- Only `.env.example` with placeholders goes into git.
- Never log or return passwords, password hashes, access/refresh tokens or full JWTs.
- Clients get generic messages for 5xx. Details (`$e->getMessage()`, DSNs, traces) go only to the log.
- SQL only through prepared statements or the query builder. No string concatenation of values.

## Microservices

- Event envelope: `{eventId, type, occurredAt, version, payload}`.
  - `type` is `entity.action` (`user.registered`, `stock.changed`) and doubles as the routing key.
  - `version` is an integer. Bump it on any breaking payload change; consumers check it.
  - Additive fields don't need a bump.
- Publish only through the transactional outbox: write the event in the same DB transaction as the change,
  and let the relay process send it. Never publish to RabbitMQ from request code.
- Consumers are idempotent by `eventId` (processed-events store). The retry chain carries
  `x-event`, `x-attempt` and `x-event-id` headers; exhausted messages go to the DLQ.
- When adding an env variable, update the root `.env.example` (used by compose) and the service's
  own `.env` / `.env.example` (used outside Docker) together.
- `JWT_SECRET` is shared by every service that verifies tokens and must be identical everywhere.
  Only auth-service issues tokens.
- Services never share code (no common package, no cross-imports). They share these conventions,
  and duplication is accepted.

## Frontend (shared)

- Strict TypeScript with no `any`. Use `unknown` + narrowing, or a real type.
- API response types live in `src/types`, not inline in components.
- Everything in `VITE_*` is public. Never put secrets there.
- Errors are parsed one way: `error` for the message and `errors` for field errors, whatever the endpoint.
- Components render. Requests and side effects live in hooks, services or providers.

## Commands

Run from the repo root unless stated otherwise. Integration tests skip, rather than fail, when the
infrastructure is down.

```bash
docker compose up -d --build
docker compose exec php php /var/www/migrate.php        # auth-service migrations
docker compose exec php php /var/www/seed.php           # first admin from ADMIN_EMAIL/ADMIN_PASSWORD
docker compose exec catalog php /var/www/artisan migrate         # catalog-service migrations
docker compose exec catalog php /var/www/artisan db:seed         # 1164 demo products; photos from cdn.dummyjson.com; first run takes minutes; safe to rerun
docker compose exec order php /var/www/artisan migrate           # order-service migrations; see backend/order-service/CLAUDE.md
docker compose exec catalog php /var/www/artisan catalog:republish  # fill order-service and search-service copies
docker compose restart <service>                        # workers/relays read code only at start
```

Tests run in the service images, using the local `vendor/`. Run them from the service directory.
In PowerShell, write each command on one line.

```bash
# auth-service: Unit, then all (needs Postgres + RabbitMQ)
docker run --rm -v "${PWD}:/app" -w /app nordshelf-php php vendor/bin/phpunit --testsuite Unit
docker run --rm -v "${PWD}:/app" -w /app --network nordshelf_network2 -e TEST_DB_HOST=postgres -e TEST_DB_PORT=5432 -e TEST_DB_PASSWORD=<POSTGRES_PASSWORD> -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_RABBITMQ_USER=guest -e TEST_RABBITMQ_PASSWORD=guest nordshelf-php php vendor/bin/phpunit

# notification-service
docker run --rm -v "${PWD}:/app" -w /app --network nordshelf_network2 -e TEST_MONGO_URI=mongodb://mongo:27017 -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_RABBITMQ_USER=guest -e TEST_RABBITMQ_PASSWORD=guest -e TEST_MAILHOG_HOST=mailhog -e TEST_MAILHOG_URL=http://mailhog:8025 nordshelf-notification php vendor/bin/phpunit

# catalog-service, order-service: see their CLAUDE.md
# search-service (Go): see backend/search-service/CLAUDE.md
# analytics-service: see backend/analytics-service/CLAUDE.md
# recommendation-service: see backend/recommendation-service/CLAUDE.md
```

Static checks, per PHP service, from the service directory in its image (as above; slow on Windows, minutes):

```bash
docker run --rm -v "${PWD}:/app" -w /app <service image> composer stan      # PHPStan level 6 + baseline
docker run --rm -v "${PWD}:/app" -w /app <service image> composer cs:check  # auth, notification: PHP CS Fixer, dry run
docker run --rm -v "${PWD}:/app" -w /app <service image> composer deptrac   # layer rules
docker run --rm -v "${PWD}:/app" -w /app nordshelf-catalog composer lint:check  # catalog: Pint, dry run
```

New code must pass `stan` without adding to `phpstan-baseline.neon`. `cs` and `lint` rewrite files; run them
only when asked.

Frontend: `npm run dev` / `npm run build` in `client/` and `admin-panel/`; `npm run lint` in both (`no-explicit-any` is an error).
Whole dev stack: `npm run work` in the root.
