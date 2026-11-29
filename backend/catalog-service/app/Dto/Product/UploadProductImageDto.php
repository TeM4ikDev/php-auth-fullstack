<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class UploadProductImageDto
{
    public function __construct(
        public int $storeId,
        public int $productId,
        public string $originalName,
        public string $extension,
        public string $mime,
        public string $contents,
    ) {}
}
