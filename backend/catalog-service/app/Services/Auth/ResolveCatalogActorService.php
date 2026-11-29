<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Auth\CatalogActor;
use App\Exceptions\NoCatalogAccessException;
use App\Repositories\Interfaces\StoreUserRepositoryInterface;

final class ResolveCatalogActorService
{
    public function __construct(private readonly StoreUserRepositoryInterface $storeUsers) {}

    public function execute(int $userId): CatalogActor
    {
        $access = $this->storeUsers->getAccess($userId);

        if ($access === null) {
            throw new NoCatalogAccessException;
        }

        return new CatalogActor($userId, $access->isSuperadmin, $access->storeIds);
    }
}
