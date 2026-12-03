# Order delivery: what the frontend has to add

For the agent working on `client/` and `admin-panel/`. The backend is done in `backend/order-service`; nothing in
`client/` or `admin-panel/` was changed for it.

## Stages

An order now carries a delivery path on top of its status:

| `stage` | Show | `status` | How it is reached |
|---|---|---|---|
| `placed` | Placed | `created`, `stock_reserved`, `payment_pending` | order created |
| `paid` | Paid | `confirmed` | Stripe webhook |
| `packing` | Packing | `confirmed` | next delivery stage |
| `shipped` | Shipped | `shipped` | next delivery stage; a tracking number appears |
| `in_transit` | In transit | `shipped` | next delivery stage |
| `out_for_delivery` | Out for delivery | `shipped` | next delivery stage |
| `delivered` | Delivered | `completed` | next delivery stage |
| `cancelled` | Cancelled | `cancelled` | cancel or no stock |
| `payment_failed` | Payment failed | `payment_failed` | payment time ran out |

Build progress and timelines from `stage` and `history`, not from `status`.

## Order object, new fields

```ts
type OrderStage =
  | 'placed' | 'paid' | 'packing' | 'shipped' | 'in_transit' | 'out_for_delivery' | 'delivered'
  | 'cancelled' | 'payment_failed'

interface IOrderHistoryEntry {
  stage: OrderStage
  note: string | null
  occurredAt: string
}

interface IOrder {
  stage: OrderStage
  nextStage: OrderStage | null
  trackingNumber: string | null
  history: IOrderHistoryEntry[]
}
```

- They come in every order response, lists included.
- `history` is oldest first. Stages that have not happened are absent: draw them from the fixed path
  `placed → paid → packing → shipped → in_transit → out_for_delivery → delivered`.
- For `cancelled` and `payment_failed` there is no path: show the history and `failureReason`.
- Orders made before this change have a history rebuilt from their dates, without the intermediate stages. Treat
  every stage before `stage` as passed even when it has no entry.

## Admin: move an order

`POST /api/orders/{id}/delivery`, role ADMIN. All body fields are optional:

```json
{ "stage": "shipped", "note": "Left the warehouse", "trackingNumber": "NS0123456789" }
```

- Moves the order one step, to `nextStage`. Send `stage` equal to the `nextStage` you showed: if someone already
  moved the order, the answer is `409` instead of skipping a step.
- `note`: up to 300 characters. `trackingNumber`: letters, digits and `-`, up to 64; used at `shipped`, generated
  when empty.
- Answers `200 {"data": Order}`, `403` for other roles, `404`, `409` when the order has no next stage, `422`.

`PATCH /api/orders/{id}/status` was removed.

## Cancelling a paid order

`POST /api/orders/{id}/cancel` now also works while `status` is `confirmed` (stages `paid` and `packing`); from
`shipped` on it answers `409`. The order becomes `cancelled`, the money is refunded and the goods return to stock.
New field `refundStatus: 'pending' | 'refunded' | null`.

## Demo mode

With `ORDER_DEMO_DELIVERY=true` paid orders move by themselves, one stage per `ORDER_DEMO_STAGE_SECONDS` (60 by
default, checked every 10 seconds). So an open order page should poll while `stage` is `paid`, `packing`,
`shipped`, `in_transit` or `out_for_delivery`: every 5–10 seconds is enough.

## Mail

The buyer gets mail on confirmation, shipping (with the tracking number), delivery, cancellation and a failed
payment. Locally it is in Mailhog, `http://localhost:8025`.

## What to build

1. **Order page** (`client/`): a vertical timeline with all stages of the path, dates and notes from `history`, the
   current stage highlighted, the tracking number with a copy button.
2. **Order list** (`client/`): progress based on `stage`, with the stage name.
3. **Orders page** (`admin-panel/`): list with a status filter (`GET /api/orders`), order details with the history,
   and a button "Mark as <nextStage>" with optional note and tracking number. Hide it when `nextStage` is `null`.
   It needs the `/api/orders` proxy in `admin-panel/vite.config.ts` and `admin-panel/nginx/default.conf`
   (`https://order-nginx:443`, `proxy_ssl_verify off`) and `order-nginx` in `depends_on` of the `admin` service.
