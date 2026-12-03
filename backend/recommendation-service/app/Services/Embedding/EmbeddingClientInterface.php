<?php

declare(strict_types=1);

namespace App\Services\Embedding;

interface EmbeddingClientInterface
{
    public function embedQuery(string $query): array;

    public function embedPassages(array $passages): array;

    public function isHealthy(): bool;
}
