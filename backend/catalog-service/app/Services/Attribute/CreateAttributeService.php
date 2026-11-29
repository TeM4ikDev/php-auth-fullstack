<?php

declare(strict_types=1);

namespace App\Services\Attribute;

use App\Dto\Attribute\AttributeDto;
use App\Dto\Attribute\AttributeResponseDto;
use App\Exceptions\AttributeCodeTakenException;
use App\Exceptions\StoreNotFoundException;
use App\Infrastructure\Interfaces\TransactionManagerInterface;
use App\Repositories\Interfaces\AttributeRepositoryInterface;
use App\Repositories\Interfaces\StoreRepositoryInterface;

final class CreateAttributeService
{
    public function __construct(
        private readonly AttributeRepositoryInterface $attributes,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly StoreRepositoryInterface $stores,
    ) {}

    public function execute(AttributeDto $data): AttributeResponseDto
    {
        if ($this->stores->getById($data->storeId) === null) {
            throw new StoreNotFoundException;
        }

        $code = (string) $data->code;

        if ($this->attributes->existsCode($data->storeId, $code)) {
            throw new AttributeCodeTakenException($code);
        }

        return $this->transactionManager->transaction(fn (): AttributeResponseDto => $this->attributes->create($data));
    }
}
