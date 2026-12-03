<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Product\EmbeddedDocumentDto;
use App\Dto\Product\ProductDocumentDto;
use App\Dto\Product\ProductSearchDto;
use App\Dto\Product\StockDto;
use App\Dto\Product\StoredProductResponseDto;

interface ProductDocumentRepositoryInterface
{
    public function lockById(int $productId): ?StoredProductResponseDto;

    public function save(ProductDocumentDto $product, string $content): void;

    public function saveStock(StockDto $stock): void;

    public function markDeleted(int $productId, int $version): void;


    public function markAllPending(): int;

    public function getPending(int $limit): array;

    public function saveEmbedding(EmbeddedDocumentDto $document): void;

    public function search(ProductSearchDto $search): array;

    public function getByIds(int $storeId, array $productIds): array;

    public function countIndexed(): int;

    public function countPending(): int;
}
