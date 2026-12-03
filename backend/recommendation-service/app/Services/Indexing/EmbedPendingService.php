<?php

declare(strict_types=1);

namespace App\Services\Indexing;

use App\Dto\Product\EmbeddedDocumentDto;
use App\Dto\Product\PendingDocumentResponseDto;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;
use App\Services\Embedding\EmbeddingClientInterface;

final class EmbedPendingService
{
    public function __construct(
        private readonly ProductDocumentRepositoryInterface $products,
        private readonly EmbeddingClientInterface $embeddings,
        private readonly int $batchSize,
    ) {}

    public function execute(): int
    {
        $done = 0;

        while (($batch = $this->products->getPending($this->batchSize)) !== []) {
            $vectors = $this->embeddings->embedPassages(array_map(
                static fn (PendingDocumentResponseDto $document): string => $document->content,
                $batch,
            ));

            foreach ($batch as $index => $document) {
                $this->products->saveEmbedding(new EmbeddedDocumentDto($document->productId, $document->revision, $vectors[$index]));
            }

            $done += count($batch);
        }

        return $done;
    }
}
