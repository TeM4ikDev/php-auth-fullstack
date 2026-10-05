<?php

declare(strict_types=1);

namespace App\Application\Dto;

final class AttributeDto
{
    /** @param list<array{id: int, value: string}> $options только для type=enum */
    public function __construct(
        public readonly int $id,
        public readonly int $storeId,
        public readonly string $code,
        public readonly string $name,
        public readonly string $type,
        public readonly array $options = [],
    ) {
    }

    /** @param list<array{id: int, value: string}> $options */
    public static function fromRow(array $row, array $options = []): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['store_id'],
            (string) $row['code'],
            (string) $row['name'],
            (string) $row['type'],
            $options,
        );
    }
}
