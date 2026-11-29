<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Auth\CatalogActor;
use App\Exceptions\StoreHasProductsException;
use App\Exceptions\StoreNotFoundException;
use App\Exceptions\SuperadminRequiredException;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class DeleteStoreService
{
    public function __construct(private readonly StoreRepositoryInterface $stores) {}

    public function execute(CatalogActor $actor, int $id): void
    {
        if (! $actor->isSuperadmin) {
            throw new SuperadminRequiredException;
        }

        if ($this->stores->hasProducts($id)) {
            throw new StoreHasProductsException;
        }

        if (! $this->stores->delete($id)) {
            throw new StoreNotFoundException;
        }
    }
}
