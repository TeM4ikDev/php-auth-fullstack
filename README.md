# php-auth-fullstack

React (Vite) + PHP за nginx, PostgreSQL, JWT-авторизация (access/refresh, сессии и blacklist в
Redis). Три микросервиса в `backend/`: **auth-service** (`backend/auth-service/`; события
(`user.registered`) публикуются через transactional outbox + отдельный процесс
`auth-outbox-relay`, а не напрямую в RabbitMQ — недоступность брокера не теряет событие),
**notification-service** (`backend/notification-service/`, consumer RabbitMQ с retry/DLQ,
идемпотентность по `eventId` (конверт `{eventId,type,occurredAt,version,payload}`), история в
MongoDB, письма через Mailhog) и **catalog-service** (`backend/catalog-service/`, Laravel —
товары/категории/атрибуты/сторы/остатки, консьюмер и outbox-relay RabbitMQ, изображения в
S3-совместимом хранилище), плюс `client/` (витрина, в т.ч. каталог) и `admin-panel/` (Refine,
управление каталогом) — без отдельного Gateway.

## Запуск через Docker

```bash
docker compose up -d --build
docker compose exec php php /var/www/migrate.php
docker compose exec php php /var/www/seed.php   # первый администратор из ADMIN_EMAIL/ADMIN_PASSWORD
docker compose exec catalog php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan db:seed   # demo-каталог на 1164 товара; фото с cdn.dummyjson.com (нужен интернет), первый запуск несколько минут, повторный безопасен
```

Сайт: `http://localhost:8081`. Админка: `http://localhost:8082`.
Notification-service API: `http://localhost:8083`. Catalog-service API: `http://localhost:8084`.
Adminer (Postgres): `http://localhost:1500`. Mailhog: `http://localhost:8025`.
RabbitMQ management UI: `http://localhost:15672` (guest/guest). MongoDB: `localhost:27017`.
Redis: `localhost:6379`. S3-совместимое хранилище изображений (adobe/s3mock): `localhost:9000`.

Catalog-service использует отдельную базу `catalog` в том же контейнере `postgres` — роль и база
создаются **init-скриптом** `backend/auth-service/database/init/10-catalog-db.sh`, который Postgres
выполняет только на пустом data-dir. Если `backend/auth-service/postgres-data` уже существует с
прошлого раза (без базы `catalog`), сначала пройдите «Полная очистка БД» ниже.

> MinIO убрал бесплатную раздачу образа `minio/minio` с Docker Hub — для локальной разработки
> используется S3-совместимый `adobe/s3mock` (сервис в compose всё равно называется `minio`).

## Всё для разработки одной командой

Нужны запущенный Docker, корневой `.env`, `npm install` в `client/` и `admin-panel/`; миграции и
seed из раздела выше выполняются один раз.

- VS Code: `Ctrl+Shift+B` запускает задачу `work` из `.vscode/tasks.json`. Сначала в терминале
  `infra` поднимается compose, затем открываются отдельные терминалы: логи `auth`, `notification`,
  `catalog` и dev-серверы `client` и `admin`.
- В браузере открываются клиент, админка, Mailhog, Adminer и RabbitMQ. Служебные панели открывает
  `scripts/open-tabs.mjs`, когда они начинают отвечать; список вкладок задаётся там же.
- Без VS Code: `npm run work` в корне делает то же самое в одном терминале.

Код PHP-сервисов смонтирован в контейнеры, поэтому правки видны без пересборки. Фоновые процессы
(`*-worker`, `*-outbox-relay`) читают код при старте: после правок нужен `docker compose restart <сервис>`.
После изменения зависимостей или `Dockerfile` — `docker compose up -d --build`.

Клиент здесь стартует как `npm run dev:docker` (проксирует `/api` на `http://localhost:8081`,
см. `client/.env.docker`). Закрытие терминалов не останавливает контейнеры: `docker compose stop`.

## Полная очистка БД (сброс с нуля)

Данные Postgres и MongoDB — это bind-mount папки на хосте (`backend/auth-service/postgres-data`,
`backend/notification-service/mongo-data`), а изображения catalog-service лежат в
`backend/catalog-service/minio-data` — ни то, ни другое не именованные Docker-тома, поэтому
`docker compose down -v` их не удаляет. Чтобы стереть всё и поднять чистую БД:

Bash / Git Bash:

```bash
docker compose down
rm -rf backend/auth-service/postgres-data backend/notification-service/mongo-data backend/catalog-service/minio-data
docker compose up -d --build
docker compose exec php php /var/www/migrate.php
docker compose exec php php /var/www/seed.php
docker compose exec catalog php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan db:seed   # demo-каталог на 1164 товара; фото с cdn.dummyjson.com (нужен интернет), первый запуск несколько минут, повторный безопасен
```

PowerShell (Windows):

```powershell
docker compose down
Remove-Item -Recurse -Force backend/auth-service/postgres-data, backend/notification-service/mongo-data, backend/catalog-service/minio-data
docker compose up -d --build
docker compose exec php php /var/www/migrate.php
docker compose exec php php /var/www/seed.php
docker compose exec catalog php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan db:seed   # demo-каталог на 1164 товара; фото с cdn.dummyjson.com (нужен интернет), первый запуск несколько минут, повторный безопасен
```

Если нужно сбросить только Postgres (например, перед интеграционными тестами с чистого листа) —
достаточно удалить `backend/auth-service/postgres-data` и пересоздать контейнер `postgres`:
`docker compose up -d --force-recreate postgres`, затем снова `migrate.php`/`seed.php`/`artisan migrate`
(удаление `postgres-data` стирает и базу `catalog` — init-скрипт создаст её заново).

## Тесты

Юнит-тесты не требуют инфраструктуры, интеграционные ходят в Postgres/Mongo/RabbitMQ/Mailhog
из compose — образы `php-auth-fullstack-php`/`php-auth-fullstack-notification` появляются после
`docker compose build` (нужны ради `pdo_pgsql`/`ext-mongodb`, которых нет в хостовом PHP). Без
поднятой инфраструктуры интеграционные тесты **скипаются** (`markTestSkipped`), а не падают.

Команды ниже — из корня репозитория; `${PWD}` работает и в bash, и в PowerShell, а вот `\` для
переноса строки — только в bash. В PowerShell те же команды пишите в одну строку (или используйте
`` ` `` вместо `\`), а переменные окружения — через `$env:ИМЯ`, а не `$ИМЯ`.

**auth-service:**

⚠️ Выберите блок под свою консоль — это два разных варианта одной и той же команды, не продолжение
друг друга. `\` в конце строки — это перенос строки для **bash**; в **PowerShell** он ничего не
значит, поэтому вставка bash-блока туда построчно ломается на `-e ...`.

Bash / Git Bash (Linux, macOS, WSL) — пароль читается прямо из корневого `.env`, руками копировать
не нужно:

```bash
cd backend/auth-service
docker run --rm -v "${PWD}:/app" -w /app php-auth-fullstack-php php vendor/bin/phpunit --testsuite Unit

POSTGRES_PASSWORD=$(grep '^POSTGRES_PASSWORD=' ../../.env | cut -d= -f2)
docker run --rm -v "${PWD}:/app" -w /app --network php-auth-fullstack_network2 \
  -e TEST_DB_HOST=postgres -e TEST_DB_PORT=5432 -e TEST_DB_PASSWORD="$POSTGRES_PASSWORD" \
  -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_RABBITMQ_USER=guest -e TEST_RABBITMQ_PASSWORD=guest \
  php-auth-fullstack-php php vendor/bin/phpunit
```

PowerShell (Windows) — каждая команда одной строкой, копировать целиком; пароль так же читается
из корневого `.env`:

```powershell
cd backend/auth-service
docker run --rm -v "${PWD}:/app" -w /app php-auth-fullstack-php php vendor/bin/phpunit --testsuite Unit
```

```powershell
$pw = (Select-String '^POSTGRES_PASSWORD=' ../../.env).Line.Split('=', 2)[1]
docker run --rm -v "${PWD}:/app" -w /app --network php-auth-fullstack_network2 -e TEST_DB_HOST=postgres -e TEST_DB_PORT=5432 -e TEST_DB_PASSWORD=$pw -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_RABBITMQ_USER=guest -e TEST_RABBITMQ_PASSWORD=guest php-auth-fullstack-php php vendor/bin/phpunit
```

**notification-service:**

Bash / Git Bash:

```bash
cd backend/notification-service
docker run --rm -v "${PWD}:/app" -w /app --network php-auth-fullstack_network2 \
  -e TEST_MONGO_URI=mongodb://mongo:27017 \
  -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_RABBITMQ_USER=guest -e TEST_RABBITMQ_PASSWORD=guest \
  -e TEST_MAILHOG_HOST=mailhog -e TEST_MAILHOG_URL=http://mailhog:8025 \
  php-auth-fullstack-notification php vendor/bin/phpunit
```

PowerShell (Windows) — одной строкой:

```powershell
cd backend/notification-service
docker run --rm -v "${PWD}:/app" -w /app --network php-auth-fullstack_network2 -e TEST_MONGO_URI=mongodb://mongo:27017 -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_RABBITMQ_USER=guest -e TEST_RABBITMQ_PASSWORD=guest -e TEST_MAILHOG_HOST=mailhog -e TEST_MAILHOG_URL=http://mailhog:8025 php-auth-fullstack-notification php vendor/bin/phpunit
```

## Запуск без Docker (бэкенд)

Требует локально поднятый Redis (например, `docker compose up -d redis`):

```bash
cd backend/auth-service
composer install
composer serve      # http://localhost:8000
composer migrate
```

Корневой `.env`/`.env.example` использует только `docker compose` для подстановки `${...}` в
`compose.yaml`. Каждый сервис при запуске вне Docker читает свой собственный `.env`
(`backend/auth-service/.env`, `backend/notification-service/.env`) — их нужно обновлять
параллельно с корневым при добавлении новых переменных. `JWT_SECRET` в обоих файлах сервисов
обязан совпадать.

## Запуск без Docker (notification-service)

Требует локально поднятые Mongo/RabbitMQ/Mailhog/Redis (например,
`docker compose up -d mongo rabbitmq mailhog redis`):

```bash
cd backend/notification-service
composer install
composer serve      # http://localhost:8001 — REST API истории уведомлений
composer consume    # отдельный процесс: consumer событий из RabbitMQ
```

## Фронтенд отдельно (dev-режим)

```bash
cd client
npm install
npm run dev
```

## Админка отдельно (dev-режим)

Требует поднятый compose (см. выше) — Vite проксирует `/api` на `http://localhost:8081`
(auth-service), а `/api/notifications` отдельно на `http://localhost:8083` (notification-service).

```bash
cd admin-panel
npm install
npm run dev   # http://localhost:5174
```

## На VPS

Порт из `compose.yaml` (по умолчанию 8081) должен быть открыт в фаерволе:

```bash
sudo ufw allow 8081/tcp
```

Если хостинг облачный — порт также открывается в security group/панели провайдера отдельно от `ufw`.
