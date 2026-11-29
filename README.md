# Nordshelf

An educational online catalog built as three PHP services and two React apps. There are no real orders or payments.

| Part | Stack | What it does |
|---|---|---|
| `backend/auth-service` | PHP, PostgreSQL, Redis | Accounts, JWT access and refresh tokens, roles |
| `backend/catalog-service` | Laravel, PostgreSQL, S3 storage | Stores, categories, attributes, products, stock, images |
| `backend/notification-service` | PHP, MongoDB | Sends emails and keeps their history |
| `client` | React, Vite, MobX | Storefront |
| `admin-panel` | Refine, Ant Design | Admin UI |

The services exchange events through RabbitMQ, using a transactional outbox on the publishing side. There is no API gateway: nginx and the Vite proxy route requests by path.

## Run with Docker

Copy `.env.example` to `.env` and fill in the passwords, `JWT_SECRET` (`openssl rand -hex 32`) and `CATALOG_APP_KEY` (`php artisan key:generate --show`). Then:

```bash
docker compose up -d --build
docker compose exec php php /var/www/migrate.php
docker compose exec php php /var/www/seed.php
docker compose exec catalog php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan db:seed
```

`seed.php` creates the first admin from `ADMIN_EMAIL` and `ADMIN_PASSWORD`. `db:seed` adds 1164 demo products and downloads their photos, so it needs internet access and takes a few minutes on the first run.

| URL | Service |
|---|---|
| http://localhost:8081 | Storefront |
| http://localhost:8082 | Admin panel |
| http://localhost:8025 | Mailhog (outgoing mail) |
| http://localhost:1500 | Adminer (PostgreSQL) |
| http://localhost:15672 | RabbitMQ |

## Development

Run `npm install` in `client` and `admin-panel` once. Then press `Ctrl+Shift+B` in VS Code, or run `npm run work` in the root. This starts the containers, the storefront dev server on port 5173 and the admin panel on port 5174.

PHP code is mounted into the containers, so changes apply without a rebuild. Workers, schedulers and outbox relays read code at startup: restart them with `docker compose restart <service>`. Rebuild after changing dependencies or a Dockerfile.

Tests, static checks and code rules are described in [AGENTS.md](AGENTS.md) and the `CLAUDE.md` file of each part.

## Reset the data

Database and image data live in folders on the host, so `docker compose down -v` does not remove them. To start from scratch, stop the stack, delete these folders and repeat the setup commands:

- `backend/auth-service/postgres-data`
- `backend/notification-service/mongo-data`
- `backend/catalog-service/minio-data`
