<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Dto\Auth\CatalogActorDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Dto\Store\StoreDto;
use App\Dto\Store\StoreResponseDto;
use App\Exceptions\StoreSlugTakenException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use App\Repositories\Interfaces\StoreUserRepositoryInterface;

final class CreateStoreService
{
    public function __construct(
        private readonly StoreRepositoryInterface $stores,
        private readonly StoreUserRepositoryInterface $storeUsers,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {}

    public function execute(CatalogActorDto $actor, StoreDto $data): StoreResponseDto
    {
        $slug = (string) $data->slug;

        if ($this->stores->existsSlug($slug)) {
            throw new StoreSlugTakenException($slug);
        }

        return $this->transactionManager->transaction(function () use ($actor, $data): StoreResponseDto {
            $store = $this->stores->create($data);

            if (! $actor->isSuperadmin) {
                $this->storeUsers->addStoreAdmin($actor->userId, $store->id);
            }

            $this->outbox->record(OutboxEventDto::storeUpdated($store));

            return $store;
        });
    }
}
