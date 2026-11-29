<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Dto\Auth\CatalogActorDto;
use App\Dto\Store\StoreDto;
use App\Dto\Store\StoreResponseDto;
use App\Exceptions\InsufficientPermissionsException;
use App\Exceptions\StoreNotFoundException;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class UpdateStoreService
{
    public function __construct(private readonly StoreRepositoryInterface $stores) {}

    public function execute(CatalogActorDto $actor, int $id, StoreDto $data): StoreResponseDto
    {
        if (! $actor->canAccessStore($id)) {
            throw new InsufficientPermissionsException;
        }

        return $this->stores->update($id, $data)
            ?? throw new StoreNotFoundException;
    }
}
