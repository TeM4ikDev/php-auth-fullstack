<?php

declare(strict_types=1);

namespace App\Services\Embedding;

use App\Dto\Embedding\EmbeddingConfigDto;
use App\Exceptions\EmbeddingUnavailableException;
use Illuminate\Http\Client\Factory;
use Throwable;

final class TeiEmbeddingClient implements EmbeddingClientInterface
{
    private const QUERY_PREFIX = 'query: ';

    private const PASSAGE_PREFIX = 'passage: ';

    public function __construct(
        private readonly Factory $http,
        private readonly EmbeddingConfigDto $config,
    ) {}

    public function embedQuery(string $query): array
    {
        return $this->embed([self::QUERY_PREFIX.$query])[0];
    }

    public function embedPassages(array $passages): array
    {
        return $this->embed(array_map(static fn (string $passage): string => self::PASSAGE_PREFIX.$passage, $passages));
    }

    public function isHealthy(): bool
    {
        try {
            return $this->http->timeout($this->config->timeoutSeconds)->get($this->config->url.'/health')->successful();
        } catch (Throwable) {
            return false;
        }
    }

    private function embed(array $inputs): array
    {
        try {
            $response = $this->http
                ->timeout($this->config->timeoutSeconds)
                ->post($this->config->url.'/embed', ['inputs' => $inputs]);
        } catch (Throwable $e) {
            throw new EmbeddingUnavailableException($e->getMessage());
        }

        $vectors = $response->successful() ? $response->json() : null;

        if (! is_array($vectors) || count($vectors) !== count($inputs) || count((array) $vectors[0]) !== $this->config->dimensions) {
            throw new EmbeddingUnavailableException("unexpected response with status {$response->status()}");
        }

        return $vectors;
    }
}
