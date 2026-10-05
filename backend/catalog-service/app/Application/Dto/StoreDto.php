<?php

declare(strict_types=1);

namespace App\Application\Dto;

final class StoreDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $slug,
        public readonly string $currency,
        public readonly string $status,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['slug'],
            (string) $row['currency'],
            (string) $row['status'],
        );
    }
}
