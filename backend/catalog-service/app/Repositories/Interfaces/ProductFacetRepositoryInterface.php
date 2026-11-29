<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Product\ProductFacetsFilterDto;

interface ProductFacetRepositoryInterface
{
    public function getList(ProductFacetsFilterDto $filter): array;
}
