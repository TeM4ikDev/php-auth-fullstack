<?php

declare(strict_types=1);

namespace App\Services\Indexing;

use App\Dto\Product\ProductDocumentDto;
use App\Enums\CatalogStatus;
use App\Repositories\Interfaces\CatalogRepositoryInterface;
use App\Repositories\Interfaces\ProductDocumentRepositoryInterface;

final class SaveProductService
{
    public function __construct(
        private readonly ProductDocumentRepositoryInterface $products,
        private readonly CatalogRepositoryInterface $catalog,
        private readonly ProductContentBuilder $content,
    ) {}

    public function execute(ProductDocumentDto $product): void
    {
        $current = $this->products->lockById($product->productId);

        if ($current !== null && ($current->status === CatalogStatus::Deleted->value || $current->productVersion >= $product->version)) {
            return;
        }

        $path = $product->categoryId === null ? [] : $this->catalog->categoryPath($product->categoryId);

        $this->products->save($product, $this->content->build($product, $path));
    }
}
