<?php

declare(strict_types=1);

namespace App\Dto;

use App\Dto\Exception\InvalidPayloadException;

final readonly class EventPayloadDto
{
    public function __construct(private array $data) {}

    public function requireString(string $field): string
    {
        $value = $this->data[$field] ?? null;

        if (!is_string($value) || $value === '') {
            throw new InvalidPayloadException($field);
        }

        return $value;
    }

    public function toArray(): array
    {
        return $this->data;
    }
}
