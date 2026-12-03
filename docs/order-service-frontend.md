# Order service: what the frontend has to add

For the agent working on `client/` (and optionally `admin-panel/`). The backend lives in `backend/order-service`;
nothing in `client/` or `admin-panel/` was changed for it.

## What exists on the backend

- `order-service` (Laravel): create, list, show, cancel orders; ship/complete for admins.
- Saga: the order reserves stock in catalog-service, then waits for a Stripe test-mode payment.
- Stripe webhook confirms the order; unpaid orders expire together with the stock reservation.
- notification-service sends mail on `order.confirmed` and `order.cancelled`.
- There are no automated tests for order-service. Payment and decline with Stripe test cards were checked by hand through `stripe-cli`.

## Proxy (needed first)

The service listens on HTTPS only, with a self-signed certificate. Locally: `https://localhost:8443`
(`http://localhost:8085` redirects there).

`client/vite.config.ts`, before the generic `/api` entry:

```ts
'/api/orders': {
  target: env.VITE_ORDER_PROXY_TARGET || 'https://localhost:8443',
  changeOrigin: true,
  secure: false,
},
```

`client/nginx/default.conf`, next to `/api/catalog`:

```nginx
location /api/orders {
    proxy_pass https://order-nginx:443;
    proxy_ssl_verify off;
}
```

Then add `order-nginx` to `depends_on` of the `nginx` service in `compose.yaml`: nginx does not start when an
upstream host cannot be resolved. `admin-panel/` needs the same two entries if it gets an orders page.

## API

All routes need `Authorization: Bearer <access token>`. A single order comes as `{"data": Order}`, a list as
`{"data": Order[], "total": number}`.

| Method and path | Who | Notes |
|---|---|---|
| `POST /api/orders` | CUSTOMER | header `Idempotency-Key` required; body `{"items":[{"productId":1,"quantity":2}]}`; `201` |
| `GET /api/orders?page=&perPage=&status=` | any role | CUSTOMER gets own orders, ADMIN and ANALYST get all |
| `GET /api/orders/{id}` | owner, ADMIN, ANALYST | someone else's order is `404` |
| `POST /api/orders/{id}/cancel` | owner, ADMIN | only before payment, otherwise `409` |
| `POST /api/orders/{id}/delivery` | ADMIN | next delivery stage, see [order-delivery-frontend.md](order-delivery-frontend.md) |

```ts
type OrderStatus =
  | 'created' | 'stock_reserved' | 'payment_pending' | 'paid' | 'confirmed'
  | 'shipped' | 'completed' | 'cancelled' | 'payment_failed'

interface IOrder {
  id: string
  userId: number
  userEmail: string
  storeId: number
  status: OrderStatus
  totalMinor: number
  currency: string
  items: { productId: number; name: string; priceMinor: number; quantity: number }[]
  clientSecret: string | null
  paymentExpiresAt: string | null
  failureReason: string | null
  createdAt: string
}
```

`clientSecret` is set only for the owner while the order is `payment_pending`.

Limits: 1–50 distinct products per order, quantity 1–100.

Errors use the usual `{"error"}` / `{"error","errors"}` shape:

- `422` product not available, products from different stores, mixed currencies, validation
  (a missing header appears as `errors.idempotencyKey`).
- `409` the same `Idempotency-Key` is still being processed, or the status does not allow the action.
- `403` the role may not do this. **`client/src/api/axios.api.ts` logs the user out on `403`**, so hide
  checkout from ADMIN and ANALYST, or stop treating `403` as a logout.

## Statuses

| Status | Show | Customer actions |
|---|---|---|
| `created`, `stock_reserved` | "Reserving the items" | cancel |
| `payment_pending` | payment form, countdown to `paymentExpiresAt` | pay, cancel |
| `confirmed` (`paid` is passed through) | "Paid" | none |
| `shipped`, `completed` | delivery state | none |
| `cancelled` | reason | none |
| `payment_failed` | "Payment time ran out" | order again |

`failureReason` is `order_cancelled`, `insufficient_stock`, `reservation_timeout` or `payment_expired`. While
the status is still `payment_pending` it may instead hold Stripe's decline message, and the customer can retry.

## Pages to add

1. **Cart** (`/cart`): kept on the client (localStorage + MobX store). Add-to-cart on `ProductCard` and
   `ProductPage`. An order belongs to **one store**, so group the cart by `storeId` and check out one group at a time.
2. **Checkout**: confirm the group and call `POST /api/orders`. Generate the key with `crypto.randomUUID()`,
   keep it while retrying the same cart, and make a new one when the cart changes. Disable the button while sending.
3. **Payment** (`/orders/:id/pay`):
   - poll `GET /api/orders/{id}` every 1–2 s while the status is `created` or `stock_reserved`;
   - stop with a "still processing" message after about 30 s; the order stays in the history;
   - on `payment_pending`, render Stripe's Payment Element with `clientSecret`;
   - call `stripe.confirmPayment({ elements, redirect: 'if_required' })`; show its error and let the user retry;
   - after success poll until `confirmed`: the status changes when the webhook arrives, not when Stripe.js returns.
4. **Order history** (`/orders`) and **order page** (`/orders/:id`), with cancel and pagination.

The server computes prices from its own product copy, so show `totalMinor` from the order, not the cart sum.

Packages: `@stripe/stripe-js`, `@stripe/react-stripe-js`. Env: `VITE_STRIPE_PUBLISHABLE_KEY` (`pk_test_...`,
public by design; the secret key must never reach the frontend). It is a build-time value, so the client Docker
build needs it too.

Test cards: `4242 4242 4242 4242` succeeds, `4000 0000 0000 9995` is declined; any future date and CVC.

## Trying it locally

Stripe keys go into the root `.env` (`STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`). The webhook secret comes from
`docker compose --profile stripe run --rm stripe-cli listen --print-secret`. Then:

```bash
docker compose --profile stripe up -d --build
docker compose exec order php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan catalog:republish
```
