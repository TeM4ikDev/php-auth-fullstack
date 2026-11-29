# auth-service (plain PHP 8.5)

No framework. The service owns its HTTP stack. Namespace `App\` → `src/`.

## Skeleton

- `public/index.php`: autoload + `Kernel::boot($basePath)->run()` only.
- `src/Kernel.php` loads `.env`, builds the `Container`, runs `config/services.php`, loads `routes/api.php`,
  then pipes the request through the global middleware (CORS, rate limit) and the `Router`.
- `src/Container/Container.php` autowires concrete classes by constructor types.
  - Register interfaces, config objects and anything built from env in `config/services.php`
    via `singleton()` / `bind()`.
  - Never call `$container->get()` outside bootstrap files.
- `routes/api.php`: `$router->post('/api/...', [Controller::class, 'method'])->middleware(AuthMiddleware::class)`.
- `src/Http/Request.php` is immutable. Use `json()`, `query()`, `routeParam()`, `attribute()` (set by middleware
  via `withAttribute()`), `bearerToken()`, `ip()`.
- `src/Http/ResponseFactory.php` provides `ok()`, `created()`, `noContent()`, `error($message, $status, $errors)`.
  Controllers return `Response` and never `echo` or `json_encode`.
- `src/Http/ExceptionHandler.php` is the only place exceptions become HTTP responses. Unknown → `error_log` + generic 500.
- Workers `migrate.php`, `seed.php` and `relay.php` reuse the same `EnvLoader` + `Container` + `config/services.php`.

## Where things live

- `src/Request/`: per-endpoint input objects, `fromArray(array $data): self`. They validate and throw
  `Request\Exception\ValidationException` with field `errors`.
- `src/Controller/`: thin. Request object → DTO → service → `Resource` → `ResponseFactory`.
  Target: services and repositories take DTOs. Today some take `Request\*` objects; don't add more.
- `src/Service/`: business logic. `src/Repository/`: `*RepositoryInterface` + `Pdo*` / `Redis*` implementations.
- `src/Dto/`: data between layers. `src/Resource/`: DTO → response array (never exposes `passwordHash`).
- `src/Config/`: one value object per concern (`JwtConfig`, `DatabaseConfig`, ...) + `EnvLoader` / `Config`.
- Exceptions go in an `Exception/` subfolder next to the layer that throws them:
  `Service/Exception/`, `Repository/Exception/`, `Request/Exception/`, `Http/Exception/`.
- Target: domain exceptions (`Service/`, `Repository/`) don't carry HTTP status codes. `ExceptionHandler`
  maps them to statuses. Today they extend `Http\Exception\HttpException`, and that is to be untangled.

## Specifics

- Issues JWTs (access + refresh) signed with `JWT_SECRET`. It's the only service that creates tokens.
- Sessions, refresh tokens and the access-token blacklist live in Redis (`Redis*Repository`).
- Events (`user.registered`): the service writes to `outbox_events` via `OutboxRepositoryInterface` inside the
  same PDO transaction as the user row. `relay.php` (`auth-outbox-relay` container) publishes them.
- Migrations are plain SQL in `database/migrations/NNNN_*.sql`, applied by `migrate.php`.
  `database/init/10-catalog-db.sh` creates the catalog DB/role on an empty Postgres data dir.
- Test doubles live in `tests/Doubles/` (`InMemory*Repository` implementing the interfaces).
