<?php

declare(strict_types=1);

namespace App\Services\Attribute;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;
use App\Exceptions\AttributeNotFoundException;
use App\Repositories\Interfaces\AttributeRepositoryInterface;

final class UpdateAttributeService
{
    public function __construct(private readonly AttributeRepositoryInterface $attributes) {}

    public function execute(int $storeId, int $id, AttributeDto $data): AttributeResponseDto
    {
        return $this->attributes->update($storeId, $id, $data)
            ?? throw new AttributeNotFoundException;
    }
}
