<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Dto\Auth\CatalogActorDto;
use App\Dto\Outbox\OutboxEventDto;
use App\Exceptions\StoreHasProductsException;
use App\Exceptions\StoreNotFoundException;
use App\Exceptions\SuperadminRequiredException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\OutboxRepositoryInterface;
use App\Repositories\Interfaces\ProductImageRepositoryInterface;
use App\Repositories\Interfaces\StoreRepositoryInterface;
use App\Services\Media\ProductImageStorage;
use Throwable;

final class DeleteStoreService
{
    public function __construct(
        private readonly StoreRepositoryInterface $stores,
        private readonly ProductImageRepositoryInterface $images,
        private readonly ProductImageStorage $storage,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OutboxRepositoryInterface $outbox,
    ) {}

    public function execute(CatalogActorDto $actor, int $id): void
    {
        if (! $actor->isSuperadmin) {
            throw new SuperadminRequiredException;
        }

        if ($this->stores->hasProducts($id)) {
            throw new StoreHasProductsException;
        }

        $objectKeys = $this->images->getObjectKeysByStore($id);

        $this->transactionManager->transaction(function () use ($id): void {
            if (! $this->stores->delete($id)) {
                throw new StoreNotFoundException;
            }

            $this->outbox->record(OutboxEventDto::storeDeleted($id));
        });

        $this->removeFiles($objectKeys);
    }

    private function removeFiles(array $objectKeys): void
    {
        try {
            $this->storage->delete($objectKeys);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
