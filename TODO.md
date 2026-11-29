# TODO

Правила — в [AGENTS.md](AGENTS.md) и `CLAUDE.md` каждой части. Внутри раздела пункты идут по приоритету.
Цифры сняты 29.11.2026.

## catalog-service

1. PHPStan baseline: 58 записей, нужны только 15, остальные относятся к уже переписанному коду.
2. Pint по старым файлам: переписывает много файлов, запускать отдельным коммитом.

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

Открытых пунктов нет.

## admin-panel

Открытых пунктов нет.

## Общее

1. README: нет прокси `/api/catalog` и `/media` у админки, нет команд тестов catalog-service и проверок.
2. Добавить проверки в CI (`stan`, `deptrac`, `lint:check` в catalog, `cs:check` в остальных, `npm run lint`).
