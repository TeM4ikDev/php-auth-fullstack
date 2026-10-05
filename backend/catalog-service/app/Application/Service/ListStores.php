<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\StoreDto;
use App\Domain\Entity;
use App\Domain\Repository\CatalogRepositoryInterface;

final class ListStores
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    /**
     * @param list<int>|null $ids ограничить конкретными сторами (для store-админа)
     * @return list<StoreDto>
     */
    public function handle(?string $status = null, ?array $ids = null): array
    {
        $criteria = [];

        if ($status !== null) {
            $criteria[] = ['status', '=', $status];
        }

        if ($ids !== null) {
            if ($ids === []) {
                return [];
            }

            $criteria[] = ['id', 'IN', $ids];
        }

        $rows = $this->repository->findBy(Entity::Store, $criteria, ['name' => 'asc']);

        return array_map(StoreDto::fromRow(...), $rows);
    }
}
