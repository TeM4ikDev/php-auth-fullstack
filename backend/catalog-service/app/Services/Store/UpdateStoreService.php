<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Dto\Auth\CatalogActorDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Store\StoreDto;
use App\Dto\Store\StoreResponseDto;
use App\Exceptions\InsufficientPermissionsException;
use App\Exceptions\StoreNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class UpdateStoreService
{
    public function __construct(
        private readonly StoreRepositoryInterface $stores,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {}

    public function execute(CatalogActorDto $actor, int $id, StoreDto $data): StoreResponseDto
    {
        if (! $actor->canAccessStore($id)) {
            throw new InsufficientPermissionsException;
        }

        return $this->transactionManager->transaction(function () use ($id, $data): StoreResponseDto {
            $store = $this->stores->update($id, $data)
                ?? throw new StoreNotFoundException;
            $this->outbox->record(OutboxEventDto::storeUpdated($store));

            return $store;
        });
    }
}
