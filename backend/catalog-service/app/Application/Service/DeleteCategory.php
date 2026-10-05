<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Domain\Entity;
use App\Domain\Exception\CategoryNotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class DeleteCategory
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    public function handle(int $storeId, int $categoryId): void
    {
        if ($this->repository->findOneBy(Entity::Category, [['id', '=', $categoryId], ['store_id', '=', $storeId]]) === null) {
            throw new CategoryNotFoundException();
        }

        // Удаление каскадом стирает дочерние категории и их closure-строки; FK products.category_id
        // стоит RESTRICT — если у категории или её потомков есть товары, удаление упадёт на уровне БД.
        $this->repository->delete(Entity::Category, $categoryId);
    }
}
