<?php

declare(strict_types=1);

namespace App\Request;

use App\Request\Exception\ValidationException;

final class SetUserBannedRequest
{
    private function __construct(
        public readonly bool $banned,
    ) {
    }

    public static function fromArray(array $data): self
    {
        if (!is_bool($data['banned'] ?? null)) {
            throw new ValidationException('Field "banned" must be a boolean.');
        }

        return new self($data['banned']);
    }
}
