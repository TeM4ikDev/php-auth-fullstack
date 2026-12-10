<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

final readonly class StoreDto
{
    public function __construct(
        public int $storeId,
        public string $status,
        public int $version,
    ) {}
}
