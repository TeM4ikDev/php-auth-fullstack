<?php

declare(strict_types=1);

namespace App\Services\Category;

use App\Dto\Category\AssignAttributeDto;
use App\Exceptions\AttributeNotFoundException;
use App\Exceptions\CategoryNotFoundException;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use App\Repositories\Interfaces\CategoryRepositoryInterface;

final class AssignAttributeToCategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly AttributeRepositoryInterface $attributes,
    ) {}

    public function execute(AssignAttributeDto $dto): void
    {
        if ($this->categories->getById($dto->storeId, $dto->categoryId) === null) {
            throw new CategoryNotFoundException;
        }

        if ($this->attributes->getById($dto->storeId, $dto->attributeId) === null) {
            throw new AttributeNotFoundException;
        }

        $this->categories->assignAttribute($dto);
    }
}
