<?php

declare(strict_types=1);

namespace App\Services\Health;

use App\Dto\Health\HealthResponseDto;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use App\Services\Embedding\EmbeddingClientInterface;

final class HealthService
{
    public function __construct(
        private readonly ProductDocumentRepositoryInterface $products,
        private readonly EmbeddingClientInterface $embeddings,
    ) {}

    public function check(): HealthResponseDto
    {
        return new HealthResponseDto(
            $this->embeddings->isHealthy(),
            $this->products->countIndexed(),
            $this->products->countPending(),
        );
    }
}
