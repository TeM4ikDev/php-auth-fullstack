# TODO

Правила — в [AGENTS.md](AGENTS.md) и `CLAUDE.md` каждой части. Внутри раздела пункты идут по приоритету.
Цифры сняты 29.11.2026.

## catalog-service

1. `composer audit`, 16 advisory в 8 пакетах. Все в prod-зависимостях, только в dev — ни одной.
   - прямая: `laravel/framework` 1 (low);
   - транзитивные: `symfony/http-foundation` 5, `symfony/routing` 3, `symfony/http-kernel` 2, `symfony/mailer` 2,
     `symfony/filesystem` 1, `symfony/mime` 1 (medium), `phpseclib/phpseclib` 1.
2. `APP_DEBUG` в `compose.yaml` по умолчанию `true`: на любой 500 клиент получает трассировку.
3. `ProductRepository`: разбить остальные большие методы (`getList` уже разобран на Pipeline-фильтры).
4. Контроллеры: `$request->toDto()`, `storeId` валидирует FormRequest (`attributes->get('storeId')` в контроллерах),
   кэш публичных списков вынести в сервисы.
5. Больше 3 параметров → DTO (например, `RetryPublisher::publishToExchange`, назначение атрибута категории).
6. Убрать статические хелперы `StockMath`, `ClosurePathCalculator`, `AttributeValueValidator`; проверки значений атрибутов вызываются из `ProductRepository` — вынести в сервис.
7. `TokenPayload::fromClaims(array)` должен принимать DTO claims.
8. `S3Client` и `AMQPMessage` создавать через сервис-провайдер.
9. Удалить `StorageInitCommand` (бакет создаётся на уровне хранилища). Демо-данные уже в сидерах.
10. Перенести `app/Auth/` и `app/Messaging/` в целевую структуру.
11. Мелочи: русские строки в коде (`ReleaseExpiredCommand`, `StorageInitCommand` в catalog-service, 1 файл в notification-service).
12. Фильтр по нескольким категориям: добавить HTTP-тест на `categoryIds` в списке товаров.
13. Разгрести проверки: PHPStan 59 записей в baseline, deptrac 5 (`ConsumeCommand` → обработчики, `StockResponseDto` → `StockMath`, `ProductRepository` → `AttributeValueValidator`), Pint по старым файлам.
14. Relay outbox не ограничивает число попыток: сообщение, которое не отправляется, повторяется бесконечно.

## auth-service

1. Доменные исключения не должны наследовать `HttpException` (8 классов); статусы назначает `ExceptionHandler`.
2. `composer audit`: 1 advisory, `phpseclib/phpseclib` (транзитивная, prod). Только в dev — ни одной.
3. Сервисы и `UserRepositoryInterface` принимают `Request\*` объекты — передавать DTO.
4. Разгрести проверки: PHPStan 9 (в baseline), deptrac 26, PHP CS Fixer 10 файлов.

## notification-service

1. `EventHandlerInterface::handle()`: 4 параметра и payload массивом → DTO.
2. `composer audit`: 1 advisory, `phpseclib/phpseclib` (транзитивная, prod). Только в dev — ни одной.
3. Разгрести проверки: PHPStan 5 (в baseline), deptrac 5, PHP CS Fixer 10 файлов.

## client

1. ESLint: 22 ошибки, 1 предупреждение (`react-hooks/set-state-in-effect` 8, `react-hooks/refs` 4,
   `react-refresh/only-export-components` 4, `no-empty` 3, `no-explicit-any` 2: `Button.tsx`, `googleButton.tsx`).
2. `getErrorMessage` не разбирает поле `errors`.
3. Имена: `googleButton.tsx`, `tgButton.tsx` → PascalCase, класс `catalogService` → `CatalogService`.

## admin-panel

1. `providers/http.ts` не разбирает поле `errors`.
2. Убрать старые `@typescript-eslint/*` v5 (рядом стоит `typescript-eslint` v8):
   `npm uninstall @typescript-eslint/eslint-plugin @typescript-eslint/parser`, затем `npm run lint` и `npm run build`.
3. ESLint: 0 ошибок, 2 предупреждения `react-refresh/only-export-components`.

## Общее

1. README: нет прокси `/api/catalog` и `/media` у админки, нет команд тестов catalog-service и проверок.
2. Добавить проверки в CI (`stan`, `deptrac`, `lint:check` в catalog, `cs:check` в остальных, `npm run lint`).
