# order-service (Laravel 12)

Same `app/` layout and rules as [catalog-service](../catalog-service/CLAUDE.md). Differences are listed here.

```
app/
├── Services/Order/        create, read, cancel, expire, CloseOrderService, OrderAccessPolicy
├── Services/Saga/         one step per class: stock reserved, rejected, payment confirmed or declined
├── Services/Delivery/     delivery stages after payment, manual and demo
├── Services/Payment/      PaymentGatewayInterface → StripePaymentGateway, webhook handling
├── Services/Product/      local product snapshot
└── Services/Messaging/    copy of catalog's publisher, retry, relay; own ConsumedMessageHandler
```

## Rules of the saga

- Statuses change only along `OrderStatus::canTransitionTo()`, and only on a row locked with `lockById`.
- An order is closed (`cancelled`, `payment_failed`) only through `CloseOrderService`, inside a transaction:
  it writes the compensation (`stock.release_requested`) and the order event to the outbox.
- `paid` and `confirmed` happen together on the Stripe webhook. A payment for a closed order is refunded and recorded
  as a refund of that order.
- A lost webhook must not lose money: before an unpaid order expires, and when a payment intent cannot be cancelled,
  `ReconcilePaymentService` asks Stripe. A payment made before the deadline confirms the order. While Stripe does not
  answer, the order stays open and is checked again.
- A closed or disabled store takes no orders (`store_snapshots`, filled from `store.updated`). `stock.commit_failed`
  cancels a paid order with a refund.
- Stripe is called outside database transactions, with idempotency keys `order-<id>` and `refund-<intent>`.
  Only classes in `Services/Payment` know about the SDK.
- Postgres is the source of truth. Redis holds only the `Idempotency-Key` of order creation.
- Prices and names come from `product_snapshots`, never from the request or a call to catalog.
- A paid order may be cancelled until it is shipped. `CloseOrderService` then asks catalog to return the stock
  (`stock.return_requested`) and marks the refund `pending`; `RefundOrderService` refunds outside the transaction and
  `order:refund-pending` retries every minute until Stripe accepts it.
- Delivery stages (`OrderStage`) move one step at a time through `AdvanceDeliveryService`; `shipped` and `delivered`
  also change the status and publish an event. Every status change writes an `order_history` entry in the same
  transaction. With `ORDER_DEMO_DELIVERY=true` the scheduler moves paid orders by itself.

## Events

Publishes `order.created`, `order.paid`, `order.confirmed`, `order.shipped`, `order.completed`, `order.cancelled`,
`order.payment_failed`, `order.refunded`, `stock.release_requested`, `stock.return_requested`. Consumes `product.created|updated|deleted`, `stock.reserved`,
`stock.reservation_failed`, `stock.commit_failed`, `store.updated`.

## Running

`order-nginx` serves HTTPS (`https://localhost:8443`) with a certificate generated at image build.
`/webhooks/stripe` has no JWT; it is verified by the Stripe signature. The worker, relay and scheduler load code at
start: restart them after changes. `stripe-cli` starts only with `--profile stripe`.

The database is created on a fresh Postgres data dir. On an existing one create it once from the repo root:

```bash
docker compose exec postgres sh /docker-entrypoint-initdb.d/20-order-db.sh
docker compose exec order php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan catalog:republish
```

Run the republish after `order-worker` has started once, so that its queue is bound.

## Checks

```powershell
docker run --rm -v "${PWD}:/app" -w /app nordshelf-order composer stan
docker run --rm -v "${PWD}:/app" -w /app nordshelf-order composer deptrac
```

```powershell
docker run --rm -v "${PWD}:/app" -w /app nordshelf-order php vendor/bin/phpunit
docker run --rm -v "${PWD}:/app" -w /app --network nordshelf_network2 -e TEST_DB_HOST=postgres -e TEST_DB_PASSWORD=<ORDER_DB_PASSWORD> -e TEST_REDIS_HOST=redis -e TEST_RABBITMQ_HOST=rabbitmq -e TEST_STRIPE_SECRET_KEY=<sk_test_...> nordshelf-order php vendor/bin/phpunit
```

The first command runs the unit and feature tests; the integration tests skip. The second needs Postgres (database
`orders_test`, rebuilt on every run), Redis and RabbitMQ; they use their own exchange `order_test_events`. The
Stripe test runs only with a test key: it creates a payment intent in that test account and cancels it.
