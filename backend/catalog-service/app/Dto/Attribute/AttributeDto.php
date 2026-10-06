<?php

declare(strict_types=1);

namespace App\Dto\Attribute;

final readonly class AttributeDto
{
    /** @param list<string> $options только для type=enum, только при создании */
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $type = null,
        public array $options = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter(
            ['code' => $this->code, 'name' => $this->name, 'type' => $this->type],
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
