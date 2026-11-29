<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Dto\Auth\CatalogActorDto;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class ListAdminStoresService
{
    public function __construct(private readonly StoreRepositoryInterface $stores) {}

    public function execute(CatalogActorDto $actor): array
    {
        return $this->stores->getList(ids: $actor->isSuperadmin ? null : $actor->storeIds);
    }
}
