<?php

declare(strict_types=1);

namespace App\Services\Indexing;

use App\Dto\Catalog\CategoryDto;
use App\Repositories\Interfaces\CatalogRepositoryInterface;

final class SaveCategoryService
{
    public function __construct(private readonly CatalogRepositoryInterface $catalog) {}

    public function execute(CategoryDto $category): void
    {
        $this->catalog->saveCategory($category);
    }
}
