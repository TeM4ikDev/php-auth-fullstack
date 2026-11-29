<?php

declare(strict_types=1);

namespace App\Services\Attribute;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;
use App\Exceptions\AttributeCodeTakenException;
use App\Repositories\Interfaces\AttributeRepositoryInterface;

final class CreateAttributeService
{
    public function __construct(private readonly AttributeRepositoryInterface $attributes) {}

    public function execute(int $storeId, AttributeDto $data): AttributeResponseDto
    {
        $code = (string) $data->code;

        if ($this->attributes->existsCode($storeId, $code)) {
            throw new AttributeCodeTakenException($code);
        }

        return $this->attributes->create($storeId, $data);
    }
}
