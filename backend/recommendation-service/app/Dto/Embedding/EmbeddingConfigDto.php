<?php

declare(strict_types=1);

namespace App\Dto\Embedding;

final readonly class EmbeddingConfigDto
{
    public function __construct(
        public string $url,
        public int $timeoutSeconds,
        public int $dimensions,
        public int $batchSize,
    ) {}
}
