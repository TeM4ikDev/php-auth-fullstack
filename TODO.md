# TODO

Правила — в [AGENTS.md](AGENTS.md) и `CLAUDE.md` каждой части. Внутри раздела пункты идут по приоритету.
Цифры сняты 29.11.2026.

## catalog-service

1. `stock.release_requested` может обогнать `order.created` (тот ушёл на повтор): заказ всё равно зарезервирует товар до истечения срока.
2. `CATALOG_RESERVATION_TTL_MINUTES` передаётся в контейнер, но в `ReserveStockService` стоит константа 30.
3. Категорию с одними мягко удалёнными товарами нельзя удалить: админ не видит товаров и получает `409`.
4. Ошибки consumer печатаются только в консоль и без `eventId`; ошибки relay пишутся лишь в `outbox_events.last_error`.
5. У диска `media` (S3) не задан таймаут.
6. `DeleteProductImageService` удаляет файл раньше записи в базе.
7. Просроченные резервы берутся без лимита в одной транзакции; неисправимые заказы трижды повторяются перед DLQ.
8. Один DTO на создание и изменение, почти все поля nullable, статусы и типы строками.
9. Чёрный список токенов читается из Redis, куда пишет auth-service: неявный контракт между сервисами.
10. deptrac из фасадов контролирует только `DB`.
11. PHPStan: уровень 6, на уровне 8 около 17 ошибок; в baseline 58 записей, нужны только 15.
12. Pint по старым файлам: переписывает много файлов, запускать отдельным коммитом.

## auth-service

1. Relay публикует в RabbitMQ без publisher confirms: событие можно пометить отправленным и потерять.
2. PHP CS Fixer: 17 файлов (`composer cs`, переписывает файлы).
3. Сверх прежнего списка: `TokenPayloadDto::fromClaims(array)` принимает массив, `RefreshTokenRepositoryInterface::store()` — 4 параметра.

## notification-service

1. Повторы и DLQ публикуются без publisher confirms: сообщение можно подтвердить и потерять.
2. PHP CS Fixer: 24 файла (`composer cs`, переписывает файлы).
3. Сверх прежнего списка: `TokenPayloadDto::fromClaims(array)` и фильтры `NotificationQueryService::list()` передаются массивами.

## client

Открытых пунктов нет.

## admin-panel

Открытых пунктов нет.

## Общее

1. README: нет прокси `/api/catalog` и `/media` у админки, нет команд тестов catalog-service и проверок.
2. Добавить проверки в CI (`stan`, `deptrac`, `lint:check` в catalog, `cs:check` в остальных, `npm run lint`).
