# Nordshelf

An educational online shop built as microservices with two React apps. Payments run through Stripe in test mode.

## What it does

**For a shopper**

- Sign up with email confirmation, browse the catalog, search with filters, keep favorites and a cart.
- See how a product's price changed over time.
- Pay with Stripe, follow the order through packing, shipping and delivery, cancel it with a refund before it is shipped.
- Ask an AI assistant for products in any language, including price changes with charts.
- Get email about confirmation, shipping, delivery, cancellation, failed payments and refunds.

**For staff**

- Admins manage users, stores, categories, attributes, products, prices, stock, images and delivery steps.
- Analysts and admins see registrations, the order funnel, gross and net revenue, best sellers, products running out,
  delivery speed and search queries.

## Architecture

| Service | Stack | Responsibility | Address |
|---|---|---|---|
| `backend/auth-service` | PHP, PostgreSQL, Redis | Accounts, JWT access and refresh tokens, roles | through the storefront, `/api/auth` |
| `backend/notification-service` | PHP, MongoDB | Sends emails and keeps their history | http://localhost:8083 |
| `backend/catalog-service` | Laravel, PostgreSQL, S3 storage | Stores, products, prices, stock reservations | http://localhost:8084 |
| `backend/order-service` | Laravel, PostgreSQL, Redis, Stripe | Checkout, payment saga, delivery, refunds | https://localhost:8443 |
| `backend/search-service` | Go, OpenSearch | Full-text search with facets | https://localhost:8444 |
| `backend/analytics-service` | Laravel, ClickHouse | Reports | https://localhost:8447 |
| `backend/recommendation-service` | Laravel, pgvector, DeepSeek, local embeddings | AI shopping assistant | https://localhost:8448 |
| `client` | React, Vite, MobX | Storefront | http://localhost:8081 |
| `admin-panel` | Refine, Ant Design | Admin panel and dashboard | http://localhost:8082 |

HTTPS services use self-signed certificates and redirect from plain HTTP. There is no API gateway: nginx and the Vite
proxies route requests by path. Services do not share code or databases. The one exception to isolation is the list of
revoked tokens, which every service reads from Redis.

### Events

Services talk through RabbitMQ (exchange `app_events`). Publishers with a database write events to an outbox in the
same transaction; consumers are idempotent, retry with delays and then move a message to a dead letter queue.

| Publisher | Events | Consumers |
|---|---|---|
| auth | `user.registered` | notification, analytics |
| catalog | `product.*`, `stock.changed`, `category.*`, `store.updated` | order, search, recommendation, analytics |
| catalog | `stock.reserved`, `stock.reservation_failed`, `stock.commit_failed` | order |
| order | `order.created`, `order.paid`, `stock.release_requested`, `stock.return_requested` | catalog |
| order | `order.paid`, `order.confirmed`, `order.shipped`, `order.completed`, `order.cancelled`, `order.payment_failed`, `order.refunded` | notification, analytics |
| search | `search.performed` | analytics |

### The life of an order

`created` → catalog reserves the stock → `payment_pending` → Stripe confirms → `confirmed` → `shipped` → `completed`.

- No stock: the order is cancelled.
- No payment in time: the order fails and the reservation is released. Before that the service asks Stripe, so a lost
  webhook does not lose a payment.
- Cancelled after payment, before shipping: the money is refunded and the goods go back to stock.

## Requirements

Docker with about 7 GB of memory and 15 GB of free disk. The first start downloads an embedding model of about 0.5 GB.

## Configuration

Copy `.env.example` to `.env` and fill in:

| Variable | Where to get it |
|---|---|
| the `*_PASSWORD` variables | choose your own |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | the first administrator |
| `JWT_SECRET` | `openssl rand -hex 32` |
| `CATALOG_APP_KEY` | `docker compose run --rm catalog php /var/www/artisan key:generate --show` |
| `STRIPE_SECRET_KEY`, `VITE_STRIPE_PUBLISHABLE_KEY` | Stripe dashboard, test mode (`sk_test_...`, `pk_test_...`) |
| `STRIPE_WEBHOOK_SECRET` | `docker compose --profile stripe run --rm stripe-cli listen --print-secret` |
| `DEEPSEEK_API_KEY` | DeepSeek platform |
| `ORDER_DEMO_DELIVERY` | `true` to let paid orders move through delivery by themselves |

Never commit `.env`.

## First run

Always start the stack with `--profile stripe`: without it `stripe-cli` does not run, and payments are noticed only
when their deadline passes.

```bash
docker compose --profile stripe up -d --build
docker compose exec php php /var/www/migrate.php
docker compose exec php php /var/www/seed.php
docker compose exec catalog php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan db:seed
docker compose exec order php /var/www/artisan migrate
docker compose exec recommendation php /var/www/artisan migrate
docker compose restart order-worker recommendation-worker search-indexer analytics-worker
docker compose exec catalog php /var/www/artisan catalog:republish
docker compose exec recommendation php /var/www/artisan recommendation:embed
```

- `seed.php` creates the first admin from `ADMIN_EMAIL` and `ADMIN_PASSWORD`.
- `db:seed` adds about 1164 demo products and downloads their photos: it needs internet access and takes a few minutes.
- To manage the catalog, that admin also needs catalog access:
  `docker compose exec catalog php /var/www/artisan catalog:grant-superadmin <userId>`. The first admin of a fresh
  database has id `1`.
- `catalog:republish` fills the product copies of the other services. The analytics worker creates its tables itself.

To fill the reports with what happened before analytics started:

```bash
docker compose exec order php /var/www/artisan order:replay-events
docker compose exec php php /var/www/replay.php
```

## Using it

| URL | What is there |
|---|---|
| http://localhost:8081 | Storefront; the assistant is at `/assistant` |
| http://localhost:8082 | Admin panel and analytics |
| http://localhost:8025 | Mailhog, all outgoing mail |
| http://localhost:1500 | Adminer for PostgreSQL |
| http://localhost:15672 | RabbitMQ management |

Database, broker, mail and storage ports listen on `127.0.0.1` only.

**Buy something:** sign up, open the confirmation link in Mailhog, add a product to the cart and pay with the test card
`4242 4242 4242 4242`, any future date and CVC. The card `4000 0000 0000 9995` is declined.

**Roles:** a new account is a customer. An admin changes roles on the Users page. Analysts see orders, notifications
and analytics.

## Development

Run `npm install` in `client` and `admin-panel` once. Then press `Ctrl+Shift+B` in VS Code, or run `npm run work` in
the root. This starts the containers, the storefront dev server on port 5173 and the admin panel on port 5174.

PHP code is mounted into the containers, so changes apply without a rebuild. Workers, schedulers and outbox relays read
code at startup: restart them with `docker compose restart <service>`. The Go service, the storefront and the admin
panel are built into their images. Rebuild after changing dependencies or a Dockerfile.

## Tests and checks

Each part describes its commands in its own `CLAUDE.md`; [AGENTS.md](AGENTS.md) has the shared rules and the commands
of the plain PHP services. GitHub Actions runs unit and feature tests, PHPStan, deptrac, `go vet`, linting and type
checks. Integration tests need the running stack and are run by hand. The search load test is a k6 script in
`backend/search-service/load`.

## Known limitations

- One `JWT_SECRET` signs and verifies tokens in all services.
- The assistant uses DeepSeek instead of Gemini, with a local embedding model.
- Orders cannot be returned after shipping.
- Nothing watches the dead letter queues.

The full list is in [TODO.md](TODO.md).

## Reset the data

Some data lives in folders on the host, the rest in named volumes. To start from scratch, run
`docker compose --profile stripe down -v`, delete these folders and repeat the first run:

- `backend/auth-service/postgres-data`
- `backend/notification-service/mongo-data`
- `backend/catalog-service/minio-data`
