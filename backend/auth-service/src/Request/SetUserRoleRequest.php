<?php

declare(strict_types=1);

namespace App\Request;

use App\Enum\UserRole;
use App\Request\Exception\ValidationException;

final class SetUserRoleRequest
{
    private function __construct(
        public readonly UserRole $role,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $role = UserRole::tryFrom(is_string($data['role'] ?? null) ? strtoupper(trim($data['role'])) : '');

        if ($role === null) {
            throw new ValidationException('Invalid role.');
        }

        return new self($role);
    }
}
