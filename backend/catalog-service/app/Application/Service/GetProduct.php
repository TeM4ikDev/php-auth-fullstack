<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\ProductDto;
use App\Domain\Entity;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class GetProduct
{
    public function __construct(
        private readonly CatalogRepositoryInterface $repository,
        private readonly HydrateProductDto $hydrate,
    ) {
    }

    public function handle(int $storeId, string $idOrSlug): ProductDto
    {
        $field = ctype_digit($idOrSlug) ? 'id' : 'slug';
        $value = $field === 'id' ? (int) $idOrSlug : $idOrSlug;

        $row = $this->repository->findOneBy(Entity::Product, [
            ['store_id', '=', $storeId],
            [$field, '=', $value],
            ['deleted_at', 'IS', null],
        ]);

        if ($row === null) {
            throw new ProductNotFoundException();
        }

        return $this->hydrate->handle($row);
    }
}
