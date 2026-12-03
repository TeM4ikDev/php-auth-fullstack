<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\Embedding\EmbeddingClientInterface;

final class FakeEmbeddingClient implements EmbeddingClientInterface
{
    private const DIMENSIONS = 384;

    public function embedQuery(string $query): array
    {
        return $this->vector($query);
    }

    public function embedPassages(array $passages): array
    {
        return array_map($this->vector(...), $passages);
    }

    public function isHealthy(): bool
    {
        return true;
    }

    private function vector(string $text): array
    {
        $vector = array_fill(0, self::DIMENSIONS, 0.01);
        $vector[str_starts_with($text, 'Lamp') ? 1 : 0] = 1.0;

        return $vector;
    }
}
