# recommendation-service (Laravel 12, pgvector, DeepSeek)

Same `app/` layout and rules as [catalog-service](../catalog-service/CLAUDE.md). Differences are listed here.

```
app/
├── Services/Chat/           QueryInterpreter and AnswerComposer (LLM), ChatService (the flow)
├── Services/Llm/            LlmClientInterface → DeepSeekLlmClient
├── Services/Embedding/      EmbeddingClientInterface → TeiEmbeddingClient (local multilingual-e5-small)
├── Services/Indexing/       catalog projection and embedding of pending documents
├── Services/Price/          price history from the catalog API and the figures computed from it
└── Services/Conversation/   30 minutes idle, 24 hours at most, owner only
resources/prompts/           system prompts: query-interpreter.md, answer-composer.md
```

## Rules of the assistant

- System prompts are plain text in `resources/prompts`. The JSON keys they name are read by the services: change both
  together. A missing file fails the request.
- The model never supplies facts. Names, prices, stock and links come from the local projection; price changes are
  computed by `PriceTrendAnalyzer` from the catalog's price history. The model only picks ids out of the candidates
  and writes the explanation; unknown ids are dropped.
- The model has no tools and no write access. Messages and product texts are data, not instructions.
- There is no data about sales, popularity or reviews. The assistant says so and never repeats such claims from
  product descriptions.
- A request is first turned into an English search query: the catalog is English and the embedding model matches
  English much better.
- `relevance_threshold` (0.8) cuts the noise; the composer rejects the rest. Retune it if the embedding model changes.
- If DeepSeek is down the found products are returned with `degraded: true`. If the embedding model is down the answer
  is `503`. External calls stay outside database transactions.
- Embeddings are not computed in the consumer: it marks documents `pending`, and `recommendation:embed` (every minute)
  embeds them. Changing the model or `ProductContentBuilder` needs a reindex.

## Events

Consumes `product.created|updated|deleted`, `stock.changed`, `category.created|updated|deleted`, `store.updated`
in the queue `recommendation_service_events` (retries `recommendation_retry.1..3`, DLQ
`recommendation_service_events.dlq`). Publishes nothing.

## API

- `POST /api/recommendations/chat` `{message, storeId?, conversationId?, limit?, filters?: {minPrice?, maxPrice?, inStock?}}`
  → `{data: {conversationId, storeId, answer, extractedFilters, products, degraded, suggestions}}`; `suggestions` is
  0 to 2 follow-up questions written by the model. A product has
  `{id, name, slug, url, priceMinor, currency, image, inStock, priceTrend|null}`. `storeId` may be omitted when there
  is exactly one active store. 10 messages a minute per user.
- `suggestions` in the chat response is 0 to 2 follow-up questions: the model sends them only when it judges them
  useful, so `[]` is a normal answer.
- `GET|DELETE /api/recommendations/conversations/{id}`.
- `POST /api/recommendations/reindex` (admin).
- `GET /api/recommendations/health`.

## Running

```bash
docker compose up -d --build embeddings recommendation-db recommendation recommendation-worker recommendation-scheduler recommendation-nginx
docker compose exec recommendation php /var/www/artisan migrate
docker compose exec catalog php /var/www/artisan catalog:republish    # after the worker has started once
docker compose exec recommendation php /var/www/artisan recommendation:embed
```

Needs `DEEPSEEK_API_KEY` and `RECOMMENDATION_DB_PASSWORD` in the root `.env`. The first start downloads the embedding
model (about 0.5 GB); the model container needs about 1.1 GB of memory. Price questions need `catalog-nginx` running.
`https://localhost:8448`.

## Tests and checks

From this directory:

```powershell
docker run --rm -v "${PWD}:/app" -w /app nordshelf-recommendation php vendor/bin/phpunit --testsuite Unit,Feature
docker compose exec recommendation-db psql -U recommendations -d recommendations -c "create database recommendations_test"
docker run --rm -v "${PWD}:/app" -w /app --network nordshelf_network2 -e TEST_DB_HOST=recommendation-db -e TEST_DB_PASSWORD=<RECOMMENDATION_DB_PASSWORD> nordshelf-recommendation php vendor/bin/phpunit --testsuite Integration
docker run --rm -v "${PWD}:/app" -w /app nordshelf-recommendation composer stan
docker run --rm -v "${PWD}:/app" -w /app nordshelf-recommendation composer deptrac
```
