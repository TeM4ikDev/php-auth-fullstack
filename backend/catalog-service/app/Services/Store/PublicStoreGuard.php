<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Exceptions\StoreNotFoundException;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class PublicStoreGuard
{
    public function __construct(private readonly StoreRepositoryInterface $stores) {}

    public function assertVisible(int $storeId): void
    {
        if (! $this->stores->isActive($storeId)) {
            throw new StoreNotFoundException;
        }
    }
}
