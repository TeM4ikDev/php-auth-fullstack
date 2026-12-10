# analytics-service (Laravel 12, ClickHouse)

Same `app/` layout and rules as [catalog-service](../catalog-service/CLAUDE.md). Differences are listed here.

```
app/
├── Services/Report/             users, orders and search reports, PeriodBuckets
├── Services/Messaging/          copy of the retry chain, own ConsumedMessageHandler
├── Infrastructure/ClickHouse/   ClickHouseClient (HTTP interface to the database)
├── Repositories/ClickHouse/     one repository per table, built on the client
└── Listeners/                   one insert per event source
```

## Rules

- No relational database and no outbox: the service only consumes events and answers reports.
- Idempotency comes from the tables: `ReplacingMergeTree` ordered by `(occurred_at, event_id)`, read with `FINAL`.
  A redelivered event has the same key. Keep `FINAL` in every query.
- Values go to ClickHouse as query parameters (`{name:Type}`) or `JSONEachRow`. Only fixed fragments are put into
  query strings.
- Names and emails from events are not stored.
- Reports are for roles `ANALYST` and `ADMIN`.

## Events

Consumes `user.registered`, `order.created|paid|completed|cancelled|payment_failed`, `search.performed`
in the queue `analytics_service_events` (retries `analytics_retry.1..3`, DLQ `analytics_service_events.dlq`).

## API

`GET /api/analytics/users|orders|search` with optional `from`, `to` (`Y-m-d`, UTC, both included, last 30 days by
default), `interval` (`day|week|month`); `search` also takes `limit` (up to 100). Responses are `{data}`.

- `users`: `registrations`, `usersTotal`, `series`.
- `orders`: `funnel` (orders created in the period and how far they got, at any time), `conversion`, `revenue` per
  currency from `order.paid` with the average order, `series` by event date.
- `search`: `searches`, `withoutResults`, `withoutResultsShare`, `series`, `topQueries`, `queriesWithoutResults`.

`GET /api/analytics/products`: `topProducts` (from `order.confirmed` items, refunded orders excluded) and
`runningOut` (current stock divided by the daily sales of the last 30 days). Orders add `delivery` (hours from paid to
shipped and to delivered) and revenue has `refundedMinor` and `netMinor`.

Figures start when the queue is first bound. Older events are filled in once the worker has started:

```bash
docker compose exec order php /var/www/artisan order:replay-events      # past orders, only into the analytics queue
docker compose exec php php /var/www/replay.php                         # past registrations
docker compose exec catalog php /var/www/artisan catalog:republish      # product names and stock
```

Replaying is safe to repeat: the events keep their ids and times. Searches have no outbox and cannot be replayed.

## Running

```bash
docker compose up -d --build clickhouse analytics analytics-worker analytics-nginx
docker compose exec analytics php /var/www/artisan analytics:migrate   # the worker also does this at start
```

`https://localhost:8447/api/analytics/health`. Needs `CLICKHOUSE_PASSWORD` in the root `.env`. The worker loads code
at start: restart it after changes. The dashboard is the `Analytics` page of the admin panel.

## Tests and checks

From this directory:

```powershell
docker run --rm -v "${PWD}:/app" -w /app nordshelf-analytics php vendor/bin/phpunit --testsuite Unit,Feature
docker run --rm -v "${PWD}:/app" -w /app --network nordshelf_network2 -e TEST_CLICKHOUSE_URL=http://clickhouse:8123 -e TEST_CLICKHOUSE_USER=analytics -e TEST_CLICKHOUSE_PASSWORD=<CLICKHOUSE_PASSWORD> nordshelf-analytics php vendor/bin/phpunit --testsuite Integration
docker run --rm -v "${PWD}:/app" -w /app nordshelf-analytics composer stan
docker run --rm -v "${PWD}:/app" -w /app nordshelf-analytics composer deptrac
```

The integration test creates the database `analytics_test` and drops it.
