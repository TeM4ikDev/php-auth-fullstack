# TODO

Правила — в [AGENTS.md](AGENTS.md) и `CLAUDE.md` каждой части. Внутри раздела пункты идут по приоритету.
Цифры сняты 29.11.2026.

## catalog-service

1. Отдельная тестовая база. Feature и Integration ходят в dev-базу `catalog`, и из-за её данных тесты падают
   (было 8 падений Feature). На чистой базе из них остаётся одно, см. пункт 2.
2. `StockServicesTest::it_does_not_reserve_anything_when_stock_is_insufficient`: `assertSame` сравнивает порядок
   ключей, а `jsonb` его меняет. Это ошибка теста, а не базы.
3. Доменные исключения в `app/Exceptions/` вместо `abort()` (46 вызовов в 24 файлах, включая репозитории и
   middleware). Перевод в HTTP — в `bootstrap/app.php`.
4. Формат ошибок валидации `{"error", "errors"}`: сейчас `errors` не отдаётся (`bootstrap/app.php`).
5. Eloquent и `DB::` только в репозиториях:
   - модели в 9 сервисах, `RequireCatalogAdmin`, `OutboxRelayCommand` и обоих обработчиках событий;
   - `DB::` вне репозиториев: 3 команды и 2 обработчика (в них — `TransactionManagerInterface`);
   - `OutboxEvent::record()` вызывается напрямую в 9 местах, нужен `OutboxRepositoryInterface`.
6. Проверки вроде «код уже занят» перенести из репозиториев в сервисы (`AttributeRepository` и другие).
7. `ProductRepository`: разбить большие методы, начиная с `getList` (фильтры через Pipeline).
8. Контроллеры: `$request->toDto()`, `storeId` валидирует FormRequest (`attributes->get('storeId')` в 17 файлах),
   кэш и логику вынести в сервисы, убрать неиспользуемый `Request` в `ListCategoryAttributesController`.
9. Больше 3 параметров → DTO (например, `RetryPublisher::publishToExchange`, назначение атрибута категории).
10. Убрать статические хелперы `StockMath`, `ClosurePathCalculator`, `AttributeValueValidator`.
11. `TokenPayload::fromClaims(array)` должен принимать DTO claims.
12. `S3Client` и `AMQPMessage` создавать через сервис-провайдер.
13. Удалить `DemoDataCommand` и `StorageInitCommand`, сделать фабрики и сиды (`database/factories/` пустая).
14. Перенести `app/Auth/` и `app/Messaging/` в целевую структуру.
15. Мелочи: лишний `$table` в `OutboxEvent` и `ProcessedEvent`; русский текст в 54 файлах; лишние комментарии.
16. Фильтр по нескольким категориям: добавить HTTP-тест на `categoryIds`, убрать новые докблоки (из-за них новое
    замечание Pint `phpdoc_align`).
17. Уязвимости в prod-зависимостях (`composer audit`: 16 advisory, 8 пакетов, среди них `laravel/framework`,
    `symfony/*`, `phpseclib`).
18. Разгрести проверки: PHPStan 68 (в baseline), deptrac 49, PHP CS Fixer 55 файлов, Pint 90 файлов.
    Решить, какой из двух форматтеров главный: они отменяют правки друг друга.

## auth-service

1. Доменные исключения не должны наследовать `HttpException` (8 классов); статусы назначает `ExceptionHandler`.
2. Сервисы и `UserRepositoryInterface` принимают `Request\*` объекты — передавать DTO.
3. `phpseclib/phpseclib`: 1 advisory (`composer audit`).
4. Разгрести проверки: PHPStan 9 (в baseline), deptrac 26, PHP CS Fixer 67 файлов (из них 61 — только
   `single_line_empty_body`).

## notification-service

1. `EventHandlerInterface::handle()`: 4 параметра и payload массивом → DTO.
2. `phpseclib/phpseclib`: 1 advisory (`composer audit`).
3. Разгрести проверки: PHPStan 5 (в baseline), deptrac 5, PHP CS Fixer 46 файлов (из них 40 — только
   `single_line_empty_body`).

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
2. Добавить проверки в CI (`stan`, `cs:check`, `deptrac`, `npm run lint`).
