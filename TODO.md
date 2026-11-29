# TODO

Правила — в [AGENTS.md](AGENTS.md) и `CLAUDE.md` каждой части. Внутри раздела пункты идут по приоритету.
Цифры сняты 29.11.2026.

## catalog-service

1. `composer audit`, 16 advisory в 8 пакетах. Все в prod-зависимостях, только в dev — ни одной.
   - прямая: `laravel/framework` 1 (low);
   - транзитивные: `symfony/http-foundation` 5, `symfony/routing` 3, `symfony/http-kernel` 2, `symfony/mailer` 2,
     `symfony/filesystem` 1, `symfony/mime` 1 (medium), `phpseclib/phpseclib` 1.
2. Доменные исключения в `app/Exceptions/` вместо `abort()` (атрибуты и категории готовы; осталось 33 вызова, включая репозитории и
   middleware). Перевод в HTTP — в `bootstrap/app.php`.
3. Формат ошибок валидации `{"error", "errors"}`: сейчас `errors` не отдаётся (`bootstrap/app.php`).
4. Eloquent и `DB::` только в репозиториях:
   - модели в 9 сервисах, `RequireCatalogAdmin`, `OutboxRelayCommand` и обоих обработчиках событий;
   - `DB::` вне репозиториев: 3 команды и 2 обработчика (в них — `TransactionManagerInterface`);
   - `OutboxEvent::record()` вызывается напрямую в 9 местах, нужен `OutboxRepositoryInterface`.
5. Проверки вроде «код уже занят» перенести из репозиториев в сервисы (атрибуты и категории готовы; остались товары и сторы).
6. `ProductRepository`: разбить остальные большие методы (`getList` уже разобран на Pipeline-фильтры).
7. Контроллеры: `$request->toDto()`, `storeId` валидирует FormRequest (`attributes->get('storeId')` в 17 файлах),
   кэш и логику вынести в сервисы, убрать неиспользуемый `Request` в `ListCategoryAttributesController`.
8. Больше 3 параметров → DTO (например, `RetryPublisher::publishToExchange`, назначение атрибута категории).
9. Убрать статические хелперы `StockMath`, `ClosurePathCalculator`, `AttributeValueValidator`.
10. `TokenPayload::fromClaims(array)` должен принимать DTO claims.
11. `S3Client` и `AMQPMessage` создавать через сервис-провайдер.
12. Удалить `StorageInitCommand` (бакет создаётся на уровне хранилища). Демо-данные уже в сидерах.
13. Перенести `app/Auth/` и `app/Messaging/` в целевую структуру.
14. Мелочи: лишний `$table` в `OutboxEvent` и `ProcessedEvent`; русские строки в коде (3 файла catalog-service, 1 notification-service).
15. Фильтр по нескольким категориям: добавить HTTP-тест на `categoryIds` в списке товаров.
16. Разгрести проверки: PHPStan 68 (в baseline), deptrac 27, Pint 90 файлов.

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
