<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Store\StoreAccessDto;

interface StoreUserRepositoryInterface
{
    public function getAccess(int $userId): ?StoreAccessDto;

    public function isSuperadmin(int $userId): bool;

    public function addSuperadmin(int $userId): void;

    public function addStoreAdmin(int $userId, int $storeId): void;
}
