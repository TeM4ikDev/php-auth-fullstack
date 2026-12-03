<?php

declare(strict_types=1);

namespace App\Dto\Catalog;

use App\Dto\Messaging\EventEnvelopeDto;

final readonly class CategoryDto
{
    public function __construct(
        public int $categoryId,
        public int $storeId,
        public ?int $parentId,
        public string $name,
        public bool $deleted,
        public int $version,
    ) {}

    public static function fromEnvelope(EventEnvelopeDto $envelope, bool $deleted): self
    {
        $parentId = $envelope->payload['parentId'] ?? null;

        return new self(
            $envelope->integer('id'),
            $envelope->integer('storeId'),
            $parentId === null ? null : (int) $parentId,
            $deleted ? '' : $envelope->text('name'),
            $deleted,
            $envelope->sequence(),
        );
    }
}
