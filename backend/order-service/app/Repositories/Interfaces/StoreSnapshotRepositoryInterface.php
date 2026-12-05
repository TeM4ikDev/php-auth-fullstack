<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Store\StoreSnapshotDto;

interface StoreSnapshotRepositoryInterface
{
    public function saveIfNewer(StoreSnapshotDto $store): void;

    public function isClosed(int $storeId): bool;
}
