# Backend review: what to fix and what to leave

For the agent (or the owner) working on `backend/`. The external review dated 2026-12-10 listed 12 findings. Each one
was checked against the code in this repository. This file says which findings are real, which are worth fixing now,
and exactly what to change. PHP is written by the owner or by a backend agent, so nothing in `backend/` was changed
while preparing this file.

Rules that apply to every task below: no comments in code, English text, strict types, DTOs between layers, domain
exceptions, a test for every fix, and `composer stan` without new baseline entries.

## Status (2026-12-10)

Tasks 1 to 6 are implemented with tests; task 7 is not started. Two decisions differ from the text below:

- Task 4: instead of a pending-email flow, the profile endpoint now refuses an email change
  (`EmailChangeNotAllowedException`, HTTP 422) and the profile form shows the email read-only. A pending address that
  becomes the login email only after confirmation is the proper next step; it needs a column, a migration and a client
  change. An admin can still change a user's email.
- Task 5: `catalog-service` and `order-service` throw `InvalidArgumentException` from the envelope DTO, because deptrac
  forbids a DTO depending on `App\Exceptions` there. The consumers already drop a malformed message with a log line.

Checked locally: unit and feature suites of auth, catalog, order, analytics and recommendation, PHPStan and deptrac
(no new errors). Not run, because Docker was down: the catalog integration test
`ProductImageDeletionOrderTest` and the Postgres-backed integration suites. Restart the workers and relays after
pulling these changes (`docker compose restart order-worker catalog-worker analytics-worker recommendation-worker`).

## Verdicts

| # | Finding | Checked | Decision |
|---|---|---|---|
| 1 | Logout leaves the current refresh token when a stale one is sent | confirmed in `AuthService::logout` | **fix** (task 1) |
| 2 | Refresh races with revocation | real but narrow; task 1 removes the easy part | later |
| 3 | Delayed Stripe webhook refunds an on-time payment | confirmed: `HandleStripeWebhookService::succeeded` passes `new DateTimeImmutable` | **fix** (task 2) |
| 4 | Delivery can advance before stock is committed | the reservation lives 30 min (`CATALOG_RESERVATION_TTL_MINUTES`), the payment window is shorter, so the failing case is hard to hit | skip, note |
| 5 | Delete arriving before create resurrects a product | confirmed in order-service and recommendation-service | **fix** (task 3) |
| 6 | Shared HS256 secret, no `iss`/`aud` | true by design: `AGENTS.md` mandates one shared `JWT_SECRET` | skip, big change |
| 7 | HTTP between browser and nginx | local development setup | skip, document for production |
| 8 | Publisher confirms do not catch unroutable events | real, known (README says to start consumers first) | later |
| 9 | Changing the email keeps `email_verified_at` | confirmed in `PdoUserRepository::UPDATE_PROFILE` | **fix** (task 4) |
| 10 | Verification mail is not durable, no resend | real UX gap | later, small feature |
| 11 | Notification can send twice | rare, SMTP cannot be exactly-once anyway | accept |
| 12 | `{}` is accepted as an event envelope | confirmed in the envelope DTO of four services | **fix** (task 5) |
| extra | Product image: storage object deleted before the database row | confirmed in `DeleteProductImageService` | **fix** (task 6) |
| mentor | Events should carry plain values, not DTOs | confirmed: 21 event classes carry DTOs | **fix** (task 7) |

Not code, but do it before any deployment: the old `.env` files are still in git history, so rotate every secret that
was in them (`JWT_SECRET`, database and RabbitMQ and MinIO passwords, `ADMIN_PASSWORD`, `CATALOG_APP_KEY`).

## Task 1. Logout and refresh must agree about the session

Files: `backend/auth-service/src/Service/AuthService.php`, the session and refresh-token repositories.

Problem: `logout` deletes only the refresh token that the client sent. If that token is stale, the current refresh
token of the same session stays stored. `refresh` does not check that the session still exists, and `touch` on a
missing Redis key does nothing, so the session lives on and refresh keeps issuing token pairs. `logout` also revokes
only the access token it was called with.

Change:
- `logout` always calls `deleteForSession` for the authenticated session and revokes every access token of that
  session through `AccessTokenRevocationService::revokeForSession`, the same way `SessionRevocationService` does.
  The refresh token in the request body is optional and must not change which session ends.
- `refresh` rejects the token with `InvalidRefreshTokenException` when the session of the stored token no longer
  exists (add an `exists` method to `SessionRepositoryInterface`).

Tests: logout with a stale refresh token then refresh with the current one fails; logout then refresh fails;
logout invalidates a second access token of the same session.

## Task 2. Use the time of payment, not the time of the webhook

Files: `backend/order-service/app/Services/Payment/HandleStripeWebhookService.php`, `StripePaymentGateway.php`,
`PaymentWebhookDto.php`.

Problem: the webhook path calls `ConfirmPaymentService::execute($id, new DateTimeImmutable)`, so a webhook that
arrives after the deadline closes the order and refunds a payment that was made in time. The gateway already has
`succeededAt()` (the charge creation time) that the reconciliation path uses.

Change: in the webhook path pass the real payment time. Either call `succeededAt($paymentIntentId)` or put the Stripe
event's `created` timestamp into `PaymentWebhookDto` and use it. Keep one rule for both paths.

Tests: payment at 12:29, deadline 12:30, webhook handled at 12:31 confirms the order; payment at 12:31 is still
refunded.

## Task 3. A deletion must survive arriving first

Files: `backend/order-service/app/Repositories/Eloquent/ProductSnapshotRepository.php`,
`SaveProductSnapshotService.php`; `backend/recommendation-service/app/Repositories/Eloquent/ProductDocumentRepository.php`
and the service that calls it.

Problem: `markDeleted` runs an `UPDATE` on an existing row. When the product row does not exist yet, nothing is
stored, and a late `product.created` inserts an active product. The services only compare versions against an
existing row.

Change: `markDeleted` becomes an upsert that writes a tombstone (id, status deleted, version/`occurredAt`) when there
is no row. The save path already ignores events for a deleted row, so a late create or update is then dropped. In
recommendation-service also make sure a tombstone is not picked up for embedding (`pending` stays false).

Tests: delete then create keeps the product deleted; create then delete deletes it; an older update after a delete is
ignored. The Go search indexer already does this and can serve as the reference.

## Task 4. A new email address must be verified

Files: `backend/auth-service/src/Repository/PdoUserRepository.php` (`UPDATE_PROFILE`), `AuthService`/profile service.

Problem: the profile update replaces `email` and keeps `email_verified_at`, so a verified account can claim an
address nobody confirmed. Tokens also keep the old email.

Change (simplest safe version): when the email changes, clear `email_verified_at`, create a verification token, send
the verification mail to the new address, and revoke the user's other sessions. When the email does not change,
nothing changes. Return a clear message so the client can tell the user to confirm the new address.

Tests: changing the email unverifies the account and sends one mail; saving the same email changes nothing.

Client note: the profile form already has the email field. After this change the client should show that a
confirmation mail was sent. Tell the frontend agent when the response shape is final.

## Task 5. Validate the event envelope

Files: `EventEnvelopeDto::fromWireBody` in `order-service`, `catalog-service`, `analytics-service` and
`recommendation-service` (same pattern in all four). `notification-service` already checks the required keys.

Problem: `{}` becomes an envelope with an empty `eventId`, an empty type and a supported version, and then goes on to
the handlers.

Change: `fromWireBody` requires `eventId` and `type` to be non-empty strings, `occurredAt` a parseable date, `version`
an integer and `payload` an array. Anything else throws, exactly like invalid JSON does today, so the consumer's
existing malformed-message path handles it (log with context, dead-letter or drop, as the service does now).

Tests: `{}`, a missing `eventId`, a non-array `payload` and a bad date are rejected; a valid envelope still passes.

## Task 6. Delete the image row first, the file second

File: `backend/catalog-service/app/Services/Product/DeleteProductImageService.php`.

Problem: the object is removed from storage before the transaction. If the database step fails, the product keeps a
reference to a file that no longer exists.

Change: delete the row and publish the update in the transaction first, then delete the storage object. A failure
after that leaves an unreferenced file, which is harmless and can be cleaned up later. Log the storage error instead
of failing the request.

Test: a storage failure after the database commit still removes the image from the product.

## Task 7. Events carry plain values

Mentor's rule: Laravel events carry simple values (`int`, `string`, `bool`, `array` of scalars), never DTOs, and the
"more than 3 parameters means a DTO" rule does not apply to them.

Files: every class in `app/Events/` and the listeners that use them:
- `analytics-service`: `OrderEventReceived`, `OrderItemsReceived`, `ProductNameReceived`, `SearchPerformedEvent`,
  `StockLevelReceived`, `UserRegisteredEvent`
- `catalog-service`: `OrderCreatedEvent`, `OrderPaidEvent`, `StockReleaseRequestedEvent`, `StockReturnRequestedEvent`
- `order-service`: `ProductChangedEvent`, `ProductDeletedEvent`, `StockCommitFailedEvent`,
  `StockReservationFailedEvent`, `StockReservedEvent`, `StoreChangedEvent`
- `recommendation-service`: `CategoryChangedEvent`, `ProductChangedEvent`, `ProductDeletedEvent`,
  `StockChangedEvent`, `StoreChangedEvent`

Change: replace the DTO property with its scalar fields, for example `OrderEventReceived` gets the fields that
`OrderEventDto` holds as separate public readonly properties. The message handler passes the values, and the listener
builds the DTO it needs for its service call. The DTOs themselves stay for service and repository boundaries.

Do this one service at a time and keep the tests green after each. It touches many files but changes no behaviour.

## Order of work

1. Tasks 2 and 6 (small, independent).
2. Task 1, then task 4 (both in auth-service).
3. Task 5, then task 3.
4. Task 7, last, one service per commit.

## Later, not part of this round

- Make refresh and revocation atomic with a session generation counter (finding 2).
- Resend endpoint for the verification mail, rate limited (finding 10).
- Mandatory routing on publish and a check that every required queue is bound (finding 8).
- Put integration suites into CI once the CI job can start the infrastructure.
- Production deployment notes: TLS in front of both nginx entry points, authentication for MongoDB and Redis, and a
  decision on asymmetric JWT keys (needs a change to the `AGENTS.md` rule about the shared secret).
