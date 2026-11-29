<?php

declare(strict_types=1);

namespace App\Dto\Store;

final readonly class StoreAccessDto
{
    public function __construct(
        public bool $isSuperadmin,
        public array $storeIds,
    ) {}
}
