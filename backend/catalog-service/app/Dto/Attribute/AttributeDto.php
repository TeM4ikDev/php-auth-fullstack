<?php

declare(strict_types=1);

namespace App\Dto\Attribute;

final readonly class AttributeDto
{
    public function __construct(
        public int $storeId,
        public ?string $code = null,
        public ?string $name = null,
        public ?string $type = null,
        public array $options = [],
    ) {}
}
