<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;

interface AttributeRepositoryInterface
{
    /** @return list<AttributeResponseDto> */
    public function getList(int $storeId): array;

    public function getById(int $storeId, int $id): ?AttributeResponseDto;

    public function create(int $storeId, AttributeDto $data): AttributeResponseDto;

    // code/type неизменны после создания — иначе существующие product_attribute_values осиротеют.
    public function update(int $storeId, int $id, AttributeDto $data): AttributeResponseDto;

    public function delete(int $storeId, int $id): bool;
}
