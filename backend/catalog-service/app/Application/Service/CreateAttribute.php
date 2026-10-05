<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Dto\AttributeDto;
use App\Domain\Entity;
use App\Domain\Exception\DuplicateKeyException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class CreateAttribute
{
    public function __construct(private readonly CatalogRepositoryInterface $repository)
    {
    }

    /** @param list<string> $optionValues только для type=enum */
    public function handle(int $storeId, string $code, string $name, string $type, array $optionValues = []): AttributeDto
    {
        if ($this->repository->findOneBy(Entity::Attribute, [['store_id', '=', $storeId], ['code', '=', $code]]) !== null) {
            throw new DuplicateKeyException(sprintf('Attribute code "%s" is already taken in this store.', $code));
        }

        return $this->repository->transaction(function () use ($storeId, $code, $name, $type, $optionValues): AttributeDto {
            $now = date('Y-m-d H:i:s');

            $id = $this->repository->insert(Entity::Attribute, [
                'store_id' => $storeId,
                'code' => $code,
                'name' => $name,
                'type' => $type,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $options = [];

            foreach ($optionValues as $position => $value) {
                $optionId = $this->repository->insert(Entity::AttributeOption, [
                    'attribute_id' => $id,
                    'value' => $value,
                    'position' => $position,
                ]);
                $options[] = ['id' => $optionId, 'value' => $value];
            }

            return AttributeDto::fromRow($this->repository->find(Entity::Attribute, $id), $options);
        });
    }
}
