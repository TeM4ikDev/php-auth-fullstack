<?php

declare(strict_types=1);

namespace App\Domain\Auth;

final class CatalogActor
{
    /** @param list<int> $storeIds */
    public function __construct(
        public readonly int $userId,
        public readonly bool $isSuperadmin,
        public readonly array $storeIds,
    ) {
    }

    public function canAccessStore(int $storeId): bool
    {
        return $this->isSuperadmin || in_array($storeId, $this->storeIds, true);
    }
}
