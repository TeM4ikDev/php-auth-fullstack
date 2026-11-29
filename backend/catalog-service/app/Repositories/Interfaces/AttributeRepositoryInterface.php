<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;

interface AttributeRepositoryInterface
{
    public function getList(int $storeId): array;

    public function getById(int $storeId, int $id): ?AttributeResponseDto;

    public function existsCode(int $storeId, string $code): bool;

    public function create(int $storeId, AttributeDto $data): AttributeResponseDto;

    // Only the name changes: a new code or type would orphan existing product_attribute_values.
    public function update(int $storeId, int $id, AttributeDto $data): ?AttributeResponseDto;

    public function delete(int $storeId, int $id): bool;
}
