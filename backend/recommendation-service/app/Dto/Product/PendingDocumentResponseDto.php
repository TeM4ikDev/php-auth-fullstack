<?php

declare(strict_types=1);

namespace App\Dto\Product;

final readonly class PendingDocumentResponseDto
{
    public function __construct(
        public int $productId,
        public int $revision,
        public string $content,
    ) {}
}
