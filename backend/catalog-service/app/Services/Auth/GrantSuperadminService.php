<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Repositories\Interfaces\StoreUserRepositoryInterface;

final class GrantSuperadminService
{
    public function __construct(private readonly StoreUserRepositoryInterface $storeUsers) {}

    public function execute(int $userId): bool
    {
        if ($this->storeUsers->isSuperadmin($userId)) {
            return false;
        }

        $this->storeUsers->addSuperadmin($userId);

        return true;
    }
}
