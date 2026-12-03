# search-service (Go, OpenSearch)

Public catalog search. No database of its own: the OpenSearch indices are filled from catalog events.

```
cmd/search/            HTTP API
cmd/indexer/           RabbitMQ consumer that fills the indices
internal/config/       env; OPENSEARCH_URL, RABBITMQ_USER and RABBITMQ_PASSWORD are required
internal/opensearch/   small HTTP client
internal/index/        index definitions, painless scripts, repository
internal/indexer/      topology, retries and DLQ, event handler
internal/search/       query builder, facets, service
internal/httpapi/      routes, parameter parsing, {"error"} / {"errors"} responses
internal/analytics/    publishes search.performed
internal/broker/       connection and publishing with confirms
nginx/                 HTTPS only, self-signed certificate generated at image build
load/search.js         k6 load test
```

## Rules

- Same repo rules as the other services: no comments, English, `gofmt`, `go vet`.
- Depend on small interfaces (`indexer.Writer`, `search.Engine`) so that tests need no engine.
- Event order is kept with `occurredAt` in microseconds as a document version. Product and stock fields have separate
  versions, so one never erases the other. A deleted product stays as a tombstone and never comes back.
- Only `status = active` products of an `active` store are returned.
- A facet is counted with every filter except its own. Selected values stay in the facet even with a zero count.
  An attribute with more than 100 distinct values is not offered unless it is selected.
- `search.performed` is sent after a response that had a query or a filter. The service has no database, so there
  is no outbox: publishing is asynchronous, confirmed, and a failure only gets logged.

## Events

Consumes `product.created|updated|deleted`, `stock.changed`, `category.created|updated|deleted`, `store.updated`
in the queue `search_service_events` (retries `search_retry.1..3`, DLQ `search_service_events.dlq`).
Publishes `search.performed {query, storeId, filters, total, timestamp}`.

## API

`GET /api/search?storeId=` with optional `q`, `categoryIds[]` (subcategories included), `minPrice`, `maxPrice`
(minor units), `inStock`, `attr[code][]`, `sort` (`relevance|oldest|newest|price_asc|price_desc|name`), `page`,
`perPage` (up to 100, first 10000 results). Response:
`{data: Product[], total, facets: {categories: [{id, parentId, name, count}], attributes: [{code, name, values:
[{value, count}]}], price: {min, max} | null, inStock}}`.

## Running

```bash
docker compose up -d --build opensearch search search-indexer search-nginx
docker compose exec catalog php /var/www/artisan catalog:republish    # fill an empty index
```

`https://localhost:8444/api/search?storeId=1`. The binaries are built into the image: rebuild after changes.
To rebuild the indices from scratch, delete them in OpenSearch, restart `search-indexer` and republish.

## Tests

From this directory:

```powershell
go test ./...
docker run --rm -v "${PWD}:/src" -w /src --network nordshelf_network2 -e TEST_OPENSEARCH_URL=http://opensearch:9200 golang:1.23-alpine go test ./internal/indexer/
docker run --rm -v "${PWD}/load:/load" --network nordshelf_network2 grafana/k6 run /load/search.js
```

The integration test creates its own prefixed indices and drops them.

## Load test

20 virtual users, 90 seconds, mixed queries and filters over 1165 products, one OpenSearch node with a 512 MB heap
on a developer machine: 15 890 requests, about 176 per second, p95 182 ms, p99 259 ms, no errors. Targets in the
script: p95 under 500 ms, p99 under 1 s.
