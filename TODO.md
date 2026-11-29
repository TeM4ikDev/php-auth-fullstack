# TODO

Правила — в [AGENTS.md](AGENTS.md) и `CLAUDE.md` каждой части. Внутри раздела пункты идут по приоритету.
Цифры сняты 29.11.2026.

## catalog-service

1. Отдельная тестовая база. Feature и Integration ходят в dev-базу `catalog`, и из-за её данных тесты падают
   (было 8 падений Feature). На чистой базе из них остаётся одно, см. пункт 3.
2. `composer audit`, 16 advisory в 8 пакетах. Все в prod-зависимостях, только в dev — ни одной.
   - прямая: `laravel/framework` 1 (low);
   - транзитивные: `symfony/http-foundation` 5, `symfony/routing` 3, `symfony/http-kernel` 2, `symfony/mailer` 2,
     `symfony/filesystem` 1, `symfony/mime` 1 (medium), `phpseclib/phpseclib` 1.
3. `StockServicesTest::it_does_not_reserve_anything_when_stock_is_insufficient`: `assertSame` сравнивает порядок
   ключей, а `jsonb` его меняет. Это ошибка теста, а не базы.
4. Доменные исключения в `app/Exceptions/` вместо `abort()` (46 вызовов в 24 файлах, включая репозитории и
   middleware). Перевод в HTTP — в `bootstrap/app.php`.
5. Формат ошибок валидации `{"error", "errors"}`: сейчас `errors` не отдаётся (`bootstrap/app.php`).
6. Eloquent и `DB::` только в репозиториях:
   - модели в 9 сервисах, `RequireCatalogAdmin`, `OutboxRelayCommand` и обоих обработчиках событий;
   - `DB::` вне репозиториев: 3 команды и 2 обработчика (в них — `TransactionManagerInterface`);
   - `OutboxEvent::record()` вызывается напрямую в 9 местах, нужен `OutboxRepositoryInterface`.
7. Проверки вроде «код уже занят» перенести из репозиториев в сервисы (`AttributeRepository` и другие).
8. `ProductRepository`: разбить большие методы, начиная с `getList` (фильтры через Pipeline).
9. Контроллеры: `$request->toDto()`, `storeId` валидирует FormRequest (`attributes->get('storeId')` в 17 файлах),
   кэш и логику вынести в сервисы, убрать неиспользуемый `Request` в `ListCategoryAttributesController`.
10. Больше 3 параметров → DTO (например, `RetryPublisher::publishToExchange`, назначение атрибута категории).
11. Убрать статические хелперы `StockMath`, `ClosurePathCalculator`, `AttributeValueValidator`.
12. `TokenPayload::fromClaims(array)` должен принимать DTO claims.
13. `S3Client` и `AMQPMessage` создавать через сервис-провайдер.
14. Удалить `DemoDataCommand` и `StorageInitCommand`, сделать фабрики и сиды (`database/factories/` пустая).
15. Перенести `app/Auth/` и `app/Messaging/` в целевую структуру.
16. Мелочи: лишний `$table` в `OutboxEvent` и `ProcessedEvent`; русский текст в 54 файлах; лишние комментарии.
17. Фильтр по нескольким категориям: добавить HTTP-тест на `categoryIds`, убрать новые докблоки (из-за них новое
    замечание Pint `phpdoc_align`).
18. Разгрести проверки: PHPStan 68 (в baseline), deptrac 49, Pint 90 файлов.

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
