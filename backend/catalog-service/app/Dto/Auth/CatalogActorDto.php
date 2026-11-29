<?php

declare(strict_types=1);

namespace App\Dto\Auth;

final readonly class CatalogActorDto
{
    public function __construct(
        public int $userId,
        public bool $isSuperadmin,
        public array $storeIds,
    ) {}

    public function canAccessStore(int $storeId): bool
    {
        return $this->isSuperadmin || in_array($storeId, $this->storeIds, true);
    }
}
